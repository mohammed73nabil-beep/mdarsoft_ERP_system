<?php

namespace App\Jobs;

use App\Models\Branch;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Scopes\BranchScope;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsUnit;
use App\Services\Zatca\ZatcaDocumentSyncService;
use App\Services\Zatca\ZatcaSubmissionSupport;
use DomainException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class SyncZatcaDocumentJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 35;

    /**
     * @var array<int, int>
     */
    public array $backoff = [60, 300];

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $documentType,
        public readonly int $documentId,
        public readonly int $businessId,
        public readonly int $branchId,
        public readonly int $egsUnitId,
        public readonly string $portalMode,
        public readonly ?int $userId = null,
        public readonly array $context = [],
    ) {}

    public function uniqueId(): string
    {
        return "{$this->documentType}:{$this->documentId}";
    }

    /**
     * Serialize ICV/PIH reservation and submission per EGS unit.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            new WithoutOverlapping("zatca-egs-{$this->egsUnitId}"),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return $this->backoff;
    }

    public function handle(ZatcaDocumentSyncService $syncService): void
    {
        // Stop immediately in core mode when live production calls are disabled
        if ($this->portalMode === 'core' && ! config('zatca.allow_production_calls', false)) {
            return;
        }

        $commercialDoc = $this->resolveAndVerifyCommercialDocument();
        $this->verifyUnitIsolation();

        $zatcaDoc = $syncService->syncDocument(
            commercialDoc: $commercialDoc,
            egsUnitId: $this->egsUnitId,
            userId: $this->userId,
            context: $this->context,
        );

        // Terminal accepted states: finished cleanly
        if (in_array($zatcaDoc->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true)) {
            return;
        }

        // Uncertain or rejected: stop immediately without throwing or auto-retrying
        if (in_array($zatcaDoc->status, [ZatcaDocument::STATUS_UNCERTAIN, ZatcaDocument::STATUS_REJECTED], true)) {
            return;
        }

        // Technical failure: allow bounded retry per $tries / $backoff using the exact same signed_xml_path
        if ($zatcaDoc->status === ZatcaDocument::STATUS_TECHNICAL_FAILED) {
            throw new RuntimeException(
                $zatcaDoc->error_message ?: "فشل تقني مؤقت أثناء مزامنة مستند ZATCA ({$zatcaDoc->uuid})."
            );
        }
    }

    private function resolveAndVerifyCommercialDocument(): SaleOrder|SaleReturn
    {
        $doc = match ($this->documentType) {
            ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER  => SaleOrder::withoutGlobalScope(BranchScope::class)->find($this->documentId),
            ZatcaDocument::DOCUMENT_TYPE_SALE_RETURN => SaleReturn::withoutGlobalScope(BranchScope::class)->find($this->documentId),
            default => throw new DomainException("نوع المستند غير مدعوم في وظيفة المزامنة: {$this->documentType}"),
        };

        if (! $doc) {
            throw new DomainException("المستند التجاري ({$this->documentType}#{$this->documentId}) غير موجود.");
        }

        if ((int) $doc->branch_id !== $this->branchId) {
            throw new DomainException('رفض عزل الفروع في SyncZatcaDocumentJob: فرع المستند لا يطابق معرف الفرع الممرر.');
        }

        $branch = Branch::withoutGlobalScope(BranchScope::class)->find($this->branchId);
        if (! $branch || (int) $branch->business_id !== $this->businessId) {
            throw new DomainException('رفض عزل المنشآت في SyncZatcaDocumentJob: المنشأة لا تطابق معرف المنشأة الممرر.');
        }

        return $doc;
    }

    private function verifyUnitIsolation(): void
    {
        $unit = ZatcaEgsUnit::find($this->egsUnitId);
        if (! $unit) {
            throw new DomainException("وحدة EGS ({$this->egsUnitId}) غير موجودة.");
        }

        if ((int) $unit->business_id !== $this->businessId || (int) $unit->branch_id !== $this->branchId) {
            throw new DomainException('رفض عزل المنشآت/الفروع في SyncZatcaDocumentJob: وحدة EGS لا تتبع نطاق المستند.');
        }

        if ((string) $unit->portal_mode !== $this->portalMode) {
            throw new DomainException(
                "تعارض وضع البوابة في SyncZatcaDocumentJob: المتوقع [{$this->portalMode}] والفعلي على الوحدة [{$unit->portal_mode}]."
            );
        }
    }
}
