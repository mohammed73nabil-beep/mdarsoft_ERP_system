<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Business;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Scopes\BranchScope;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Models\ZatcaSetting;
use App\Models\ZatcaSyncLog;
use App\Services\Zatca\ZatcaDocumentSyncService;
use App\Services\Zatca\ZatcaSubmissionSupport;
use App\Support\ZatcaTlv;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class ZatcaService
{
    public function updateComplianceSettings(array $data): ZatcaSetting
    {
        return DB::transaction(function () use ($data) {
            $settings = ZatcaSetting::current();
            $settings->update([
                'disable_discount'      => (bool) ($data['disable_discount'] ?? $settings->disable_discount),
                'disable_order_tax'     => (bool) ($data['disable_order_tax'] ?? $settings->disable_order_tax),
                'default_zero_discount' => (bool) ($data['default_zero_discount'] ?? $settings->default_zero_discount),
            ]);

            return $settings->fresh();
        });
    }

    public function updateAutoSyncSchedule(string $schedule): ZatcaSetting
    {
        return DB::transaction(function () use ($schedule) {
            $settings = ZatcaSetting::current();
            $settings->update(['auto_sync_schedule' => $schedule]);

            return $settings->fresh();
        });
    }

    /**
     * Save branch onboarding configuration and attempt ZATCA CSID onboarding
     * if an external gateway URL is configured for the selected portal mode.
     *
     * @return array{config: ZatcaBranchConfig, success: bool, message: string}
     */
    public function submitBranchOnboarding(Branch $branch, array $data): array
    {
        return DB::transaction(function () use ($branch, $data) {
            $portalMode = (string) ($data['portal_mode'] ?? 'developer');

            $config = ZatcaBranchConfig::withoutGlobalScope(BranchScope::class)->updateOrCreate(
                ['branch_id' => $branch->id],
                [
                    'portal_mode'         => $portalMode,
                    'otp'                 => $data['otp'] ?? null,
                    'email'               => $data['email'] ?? null,
                    'common_name'         => $data['common_name'] ?? $branch->name,
                    'country_code'        => $data['country_code'] ?? 'SA',
                    'organizational_unit' => $data['organizational_unit'] ?? null,
                    'organization_name'   => $data['organization_name'] ?? null,
                    'egs_serial'          => $data['egs_serial'] ?? null,
                    'vat_number'          => $data['vat_number'] ?? null,
                    'vat_name'            => $data['vat_name'] ?? null,
                    'invoice_type'        => $data['invoice_type'] ?? 'Together (B2B & B2C Invoice)',
                    'registered_address'  => $data['registered_address'] ?? null,
                    'business_category'   => $data['business_category'] ?? null,
                    'crn'                 => $data['crn'] ?? null,
                    'street_name'         => $data['street_name'] ?? null,
                    'building_number'     => $data['building_number'] ?? null,
                    'plot_identification' => $data['plot_identification'] ?? null,
                    'subdivision'         => $data['subdivision'] ?? null,
                    'city_name'           => $data['city_name'] ?? null,
                    'postal_zone'         => $data['postal_zone'] ?? null,
                    'country_name'        => $data['country_name'] ?? 'المملكة العربية السعودية',
                ]
            );

            $endpoint = config("services.zatca.endpoints.{$portalMode}");

            if (empty($endpoint)) {
                $msg = 'تم حفظ بيانات التسجيل المبدئي للفرع محلياً، ولكن بوابة ZATCA الخارجية غير مهيأة (يتطلب ضبط رابط البوابة وشهادة CSID ورمز OTP فعلي).';
                $config->update([
                    'is_onboarded' => false,
                    'last_error'   => $msg,
                ]);

                $this->logAttempt('BranchOnboarding', $branch->id, $branch->id, $portalMode, 'rejected', [
                    'egs_serial' => $config->egs_serial,
                    'vat_number' => $config->vat_number,
                ], null, $msg);

                return [
                    'config'  => $config->fresh(),
                    'success' => false,
                    'message' => $msg,
                ];
            }

            try {
                $payload = [
                    'portal_mode'         => $portalMode,
                    'otp'                 => $config->otp,
                    'common_name'         => $config->common_name,
                    'country_code'        => $config->country_code,
                    'organizational_unit' => $config->organizational_unit,
                    'organization_name'   => $config->organization_name,
                    'egs_serial'          => $config->egs_serial,
                    'vat_number'          => $config->vat_number,
                    'crn'                 => $config->crn,
                    'invoice_type'        => $config->invoice_type,
                ];

                $response = Http::timeout(15)->post(rtrim($endpoint, '/') . '/compliance', $payload);

                if ($response->successful()) {
                    $config->update([
                        'is_onboarded' => true,
                        'onboarded_at' => now(),
                        'last_error'   => null,
                    ]);

                    $this->logAttempt('BranchOnboarding', $branch->id, $branch->id, $portalMode, 'accepted', $payload, $response->json(), null);

                    return [
                        'config'  => $config->fresh(),
                        'success' => true,
                        'message' => 'تم إتمام التسجيل المبدئي للفرع مع بوابة ZATCA بنجاح.',
                    ];
                }

                $errMsg = 'رفضت بوابة ZATCA طلب التسجيل المبدئي (HTTP ' . $response->status() . ').';
                $config->update([
                    'is_onboarded' => false,
                    'last_error'   => $errMsg,
                ]);

                $this->logAttempt('BranchOnboarding', $branch->id, $branch->id, $portalMode, 'rejected', $payload, $response->json(), $errMsg);

                return [
                    'config'  => $config->fresh(),
                    'success' => false,
                    'message' => $errMsg,
                ];
            } catch (ConnectionException|Throwable $e) {
                $errMsg = 'تعذر الاتصال ببوابة ZATCA: ' . $e->getMessage();
                $config->update([
                    'is_onboarded' => false,
                    'last_error'   => $errMsg,
                ]);

                $this->logAttempt('BranchOnboarding', $branch->id, $branch->id, $portalMode, 'rejected', null, null, $errMsg);

                return [
                    'config'  => $config->fresh(),
                    'success' => false,
                    'message' => $errMsg,
                ];
            }
        });
    }

    /**
     * Sync a single SaleOrder with ZATCA. Idempotent: already accepted orders are returned as-is.
     *
     * @return array{order: SaleOrder, success: bool, message: string}
     */
    public function syncInvoice(SaleOrder $order, ?int $egsUnitId = null): array
    {
        $orderForScope = SaleOrder::withoutGlobalScope(BranchScope::class)
            ->with('branch')
            ->findOrFail($order->id);

        $businessId = (int) ($orderForScope->branch?->business_id ?? 0);
        $branchId = (int) $orderForScope->branch_id;
        if ($businessId <= 0 || $branchId <= 0) {
            throw new DomainException('تعذر تحديد المنشأة أو الفرع المرتبط بفاتورة المبيعات.');
        }

        if ($unit = $this->findActivePhase2Unit($businessId, $branchId, $egsUnitId)) {
            $zatcaDoc = app(ZatcaDocumentSyncService::class)->syncSaleOrder(
                order: $orderForScope,
                egsUnitId: $unit->id,
                userId: Auth::id(),
            );

            return [
                'order'   => $orderForScope->fresh(),
                'success' => in_array($zatcaDoc->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true),
                'message' => $this->formatPhase2SyncMessage($orderForScope->order_number, $zatcaDoc),
            ];
        }

        return DB::transaction(function () use ($order) {
            $order = SaleOrder::withoutGlobalScope(BranchScope::class)
                ->with(['contact', 'branch.business', 'lines'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->zatca_status === 'accepted') {
                return [
                    'order'   => $order,
                    'success' => true,
                    'message' => "الفاتورة ({$order->order_number}) متزامنة بنجاح مسبقاً.",
                ];
            }

            if (in_array($order->status, ['draft', 'cancelled'], true)) {
                throw new DomainException('لا يمكن مزامنة فاتورة مسودة أو ملغاة مع ZATCA.');
            }

            $branchConfig = ZatcaBranchConfig::withoutGlobalScope(BranchScope::class)
                ->where('branch_id', $order->branch_id)
                ->first();

            $portalMode = $branchConfig?->portal_mode ?? 'developer';

            if (! $branchConfig || empty($branchConfig->vat_number)) {
                $errMsg = 'بيانات التسجيل المبدئي للفرع (الرقم الضريبي وإعدادات البوابة) غير مكتملة.';
                $order->update([
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleOrder', $order->id, (int) $order->branch_id, $portalMode, 'rejected', null, null, $errMsg);

                return ['order' => $order->fresh(), 'success' => false, 'message' => $errMsg];
            }

            if ($portalMode === 'core' && ! $branchConfig->is_onboarded) {
                $errMsg = 'الفرع غير مسجل مبدئياً (Onboarding) في بيئة Core الفعلية؛ يرجى إتمام التسجيل المبدئي أولاً.';
                $order->update([
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleOrder', $order->id, (int) $order->branch_id, $portalMode, 'rejected', null, null, $errMsg);

                return ['order' => $order->fresh(), 'success' => false, 'message' => $errMsg];
            }

            $uuid = $order->zatca_uuid ?: (string) Str::uuid();
            $business = $order->branch?->business ?? ($order->branch?->business_id ? Business::find($order->branch->business_id) : null);
            $sellerName = $branchConfig->organization_name ?: ($business?->name ?? 'ERP');
            $vatNumber  = $branchConfig->vat_number ?: ($business?->tax_number ?? '');
            $isoTime    = ($order->created_at ?? now())->toIso8601String();
            $qrCode     = ZatcaTlv::encode($sellerName, $vatNumber, $isoTime, (string) $order->total_amount, (string) $order->tax_amount);
            $hash       = hash('sha256', $uuid . '|' . $order->order_number . '|' . $order->total_amount . '|' . $order->tax_amount);

            $endpoint = config("services.zatca.endpoints.{$portalMode}");
            if (empty($endpoint)) {
                $errMsg = "تعذر إرسال الفاتورة ({$order->order_number}): رابط بوابة ZATCA لبيئة ({$portalMode}) غير مهيأ في إعدادات النظام.";
                $order->update([
                    'zatca_uuid'        => $uuid,
                    'invoice_hash'      => $hash,
                    'qr_code'           => $qrCode,
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleOrder', $order->id, (int) $order->branch_id, $portalMode, 'rejected', [
                    'uuid' => $uuid,
                    'order_number' => $order->order_number,
                ], null, $errMsg);

                return ['order' => $order->fresh(), 'success' => false, 'message' => $errMsg];
            }

            try {
                $payload = [
                    'uuid'         => $uuid,
                    'invoice_hash' => $hash,
                    'order_number' => $order->order_number,
                    'total_amount' => (string) $order->total_amount,
                    'tax_amount'   => (string) $order->tax_amount,
                    'qr_code'      => $qrCode,
                    'portal_mode'  => $portalMode,
                ];

                $response = Http::timeout(15)->post(rtrim($endpoint, '/') . '/invoices/reporting', $payload);

                if ($response->successful()) {
                    $order->update([
                        'zatca_uuid'         => $uuid,
                        'invoice_hash'       => $hash,
                        'qr_code'            => $qrCode,
                        'zatca_status'       => 'accepted',
                        'zatca_submitted_at' => now(),
                        'zatca_portal_mode'  => $portalMode,
                        'zatca_error'        => null,
                    ]);
                    $this->logAttempt('SaleOrder', $order->id, (int) $order->branch_id, $portalMode, 'accepted', $payload, $response->json(), null);

                    return [
                        'order'   => $order->fresh(),
                        'success' => true,
                        'message' => "تمت مزامنة الفاتورة ({$order->order_number}) مع ZATCA بنجاح.",
                    ];
                }

                $errMsg = "فشلت مزامنة الفاتورة ({$order->order_number}): استجابة البوابة HTTP " . $response->status();
                $order->update([
                    'zatca_uuid'        => $uuid,
                    'invoice_hash'      => $hash,
                    'qr_code'           => $qrCode,
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleOrder', $order->id, (int) $order->branch_id, $portalMode, 'rejected', $payload, $response->json(), $errMsg);

                return ['order' => $order->fresh(), 'success' => false, 'message' => $errMsg];
            } catch (ConnectionException|Throwable $e) {
                $errMsg = "تعذر الاتصال ببوابة ZATCA للفاتورة ({$order->order_number}): " . $e->getMessage();
                $order->update([
                    'zatca_uuid'        => $uuid,
                    'invoice_hash'      => $hash,
                    'qr_code'           => $qrCode,
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleOrder', $order->id, (int) $order->branch_id, $portalMode, 'rejected', null, null, $errMsg);

                return ['order' => $order->fresh(), 'success' => false, 'message' => $errMsg];
            }
        });
    }

    /**
     * Sync a single SaleReturn (Credit Note) with ZATCA. Idempotent.
     *
     * @return array{return: SaleReturn, success: bool, message: string}
     */
    public function syncReturn(SaleReturn $saleReturn, ?int $egsUnitId = null): array
    {
        $returnForScope = SaleReturn::withoutGlobalScope(BranchScope::class)
            ->with('branch')
            ->findOrFail($saleReturn->id);

        $businessId = (int) ($returnForScope->branch?->business_id ?? 0);
        $branchId = (int) $returnForScope->branch_id;
        if ($businessId <= 0 || $branchId <= 0) {
            throw new DomainException('تعذر تحديد المنشأة أو الفرع المرتبط بمرتجع المبيعات.');
        }

        if ($unit = $this->findActivePhase2Unit($businessId, $branchId, $egsUnitId)) {
            $zatcaDoc = app(ZatcaDocumentSyncService::class)->syncSaleReturn(
                saleReturn: $returnForScope,
                egsUnitId: $unit->id,
                userId: Auth::id(),
            );

            return [
                'return'  => $returnForScope->fresh(),
                'success' => in_array($zatcaDoc->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true),
                'message' => $this->formatPhase2SyncMessage($returnForScope->return_number, $zatcaDoc),
            ];
        }

        return DB::transaction(function () use ($saleReturn) {
            $saleReturn = SaleReturn::withoutGlobalScope(BranchScope::class)
                ->with(['originalSale', 'contact', 'branch.business'])
                ->whereKey($saleReturn->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($saleReturn->zatca_status === 'accepted') {
                return [
                    'return'  => $saleReturn,
                    'success' => true,
                    'message' => "إشعار الدائن ({$saleReturn->return_number}) متزامن بنجاح مسبقاً.",
                ];
            }

            if ($saleReturn->status !== 'confirmed') {
                throw new DomainException('لا يمكن مزامنة مرتجع غير مؤكد مع ZATCA.');
            }

            $branchConfig = ZatcaBranchConfig::withoutGlobalScope(BranchScope::class)
                ->where('branch_id', $saleReturn->branch_id)
                ->first();

            $portalMode = $branchConfig?->portal_mode ?? 'developer';

            if (! $branchConfig || empty($branchConfig->vat_number)) {
                $errMsg = 'بيانات التسجيل المبدئي للفرع (الرقم الضريبي وإعدادات البوابة) غير مكتملة.';
                $saleReturn->update([
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleReturn', $saleReturn->id, (int) $saleReturn->branch_id, $portalMode, 'rejected', null, null, $errMsg);

                return ['return' => $saleReturn->fresh(), 'success' => false, 'message' => $errMsg];
            }

            $uuid = $saleReturn->zatca_uuid ?: (string) Str::uuid();
            $business = $saleReturn->branch?->business ?? ($saleReturn->branch?->business_id ? Business::find($saleReturn->branch->business_id) : null);
            $sellerName = $branchConfig->organization_name ?: ($business?->name ?? 'ERP');
            $vatNumber  = $branchConfig->vat_number ?: ($business?->tax_number ?? '');
            $isoTime    = ($saleReturn->created_at ?? now())->toIso8601String();
            $qrCode     = ZatcaTlv::encode($sellerName, $vatNumber, $isoTime, (string) $saleReturn->total_amount, (string) $saleReturn->tax_amount);
            $hash       = hash('sha256', $uuid . '|' . $saleReturn->return_number . '|' . $saleReturn->total_amount . '|' . $saleReturn->tax_amount);

            $endpoint = config("services.zatca.endpoints.{$portalMode}");
            if (empty($endpoint)) {
                $errMsg = "تعذر إرسال إشعار الدائن ({$saleReturn->return_number}): رابط بوابة ZATCA لبيئة ({$portalMode}) غير مهيأ.";
                $saleReturn->update([
                    'zatca_uuid'        => $uuid,
                    'invoice_hash'      => $hash,
                    'qr_code'           => $qrCode,
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleReturn', $saleReturn->id, (int) $saleReturn->branch_id, $portalMode, 'rejected', [
                    'uuid' => $uuid,
                    'return_number' => $saleReturn->return_number,
                ], null, $errMsg);

                return ['return' => $saleReturn->fresh(), 'success' => false, 'message' => $errMsg];
            }

            try {
                $payload = [
                    'uuid'            => $uuid,
                    'invoice_hash'    => $hash,
                    'return_number'   => $saleReturn->return_number,
                    'original_number' => $saleReturn->originalSale?->order_number,
                    'total_amount'    => (string) $saleReturn->total_amount,
                    'tax_amount'      => (string) $saleReturn->tax_amount,
                    'qr_code'         => $qrCode,
                    'portal_mode'     => $portalMode,
                ];

                $response = Http::timeout(15)->post(rtrim($endpoint, '/') . '/invoices/reporting', $payload);

                if ($response->successful()) {
                    $saleReturn->update([
                        'zatca_uuid'         => $uuid,
                        'invoice_hash'       => $hash,
                        'qr_code'            => $qrCode,
                        'zatca_status'       => 'accepted',
                        'zatca_submitted_at' => now(),
                        'zatca_portal_mode'  => $portalMode,
                        'zatca_error'        => null,
                    ]);
                    $this->logAttempt('SaleReturn', $saleReturn->id, (int) $saleReturn->branch_id, $portalMode, 'accepted', $payload, $response->json(), null);

                    return [
                        'return'  => $saleReturn->fresh(),
                        'success' => true,
                        'message' => "تمت مزامنة إشعار الدائن ({$saleReturn->return_number}) مع ZATCA بنجاح.",
                    ];
                }

                $errMsg = "فشلت مزامنة إشعار الدائن ({$saleReturn->return_number}): استجابة البوابة HTTP " . $response->status();
                $saleReturn->update([
                    'zatca_uuid'        => $uuid,
                    'invoice_hash'      => $hash,
                    'qr_code'           => $qrCode,
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleReturn', $saleReturn->id, (int) $saleReturn->branch_id, $portalMode, 'rejected', $payload, $response->json(), $errMsg);

                return ['return' => $saleReturn->fresh(), 'success' => false, 'message' => $errMsg];
            } catch (ConnectionException|Throwable $e) {
                $errMsg = "تعذر الاتصال ببوابة ZATCA لإشعار الدائن ({$saleReturn->return_number}): " . $e->getMessage();
                $saleReturn->update([
                    'zatca_uuid'        => $uuid,
                    'invoice_hash'      => $hash,
                    'qr_code'           => $qrCode,
                    'zatca_status'      => 'rejected',
                    'zatca_portal_mode' => $portalMode,
                    'zatca_error'       => $errMsg,
                ]);
                $this->logAttempt('SaleReturn', $saleReturn->id, (int) $saleReturn->branch_id, $portalMode, 'rejected', null, null, $errMsg);

                return ['return' => $saleReturn->fresh(), 'success' => false, 'message' => $errMsg];
            }
        });
    }

    /**
     * Reset ZATCA sync state ONLY for developer and simulation portal invoices/returns.
     * Core (live) invoices and Phase 2 zatca_documents records are never modified or deleted.
     */
    public function cancelSimulationSync(?int $branchId = null, ?string $portalMode = null): int
    {
        if ($portalMode === 'core') {
            throw new DomainException('يُمنع إلغاء مزامنة بيئة الإنتاج الفعلية (core) قطعياً.');
        }

        if ($branchId !== null) {
            $branchConfigMode = ZatcaBranchConfig::withoutGlobalScope(BranchScope::class)
                ->where('branch_id', $branchId)
                ->value('portal_mode');

            $hasCoreUnitOnly = \App\Models\ZatcaEgsUnit::where('branch_id', $branchId)
                ->where('portal_mode', 'core')
                ->exists()
                && ! \App\Models\ZatcaEgsUnit::where('branch_id', $branchId)
                    ->whereIn('portal_mode', ['developer', 'simulation'])
                    ->exists();

            if ($branchConfigMode === 'core' || $hasCoreUnitOnly) {
                throw new DomainException('يُمنع إلغاء المزامنة لفرع مضبوط على بيئة الإنتاج الفعلية (core).');
            }
        }

        return DB::transaction(function () use ($branchId) {
            $orderQuery = SaleOrder::withoutGlobalScope(BranchScope::class)
                ->whereIn('zatca_portal_mode', ['developer', 'simulation'])
                ->whereNotNull('zatca_status');

            $returnQuery = SaleReturn::withoutGlobalScope(BranchScope::class)
                ->whereIn('zatca_portal_mode', ['developer', 'simulation'])
                ->whereNotNull('zatca_status');

            if ($branchId) {
                $orderQuery->where('branch_id', $branchId);
                $returnQuery->where('branch_id', $branchId);
            }

            $count = 0;

            foreach ($orderQuery->lockForUpdate()->get() as $order) {
                $order->update([
                    'zatca_uuid'         => null,
                    'invoice_hash'       => null,
                    'qr_code'            => null,
                    'zatca_status'       => null,
                    'zatca_submitted_at' => null,
                    'zatca_portal_mode'  => null,
                    'zatca_error'        => null,
                ]);
                $count++;
            }

            foreach ($returnQuery->lockForUpdate()->get() as $saleReturn) {
                $saleReturn->update([
                    'zatca_uuid'         => null,
                    'invoice_hash'       => null,
                    'qr_code'            => null,
                    'zatca_status'       => null,
                    'zatca_submitted_at' => null,
                    'zatca_portal_mode'  => null,
                    'zatca_error'        => null,
                ]);
                $count++;
            }

            return $count;
        });
    }

    private function logAttempt(
        string $docType,
        int $docId,
        int $branchId,
        string $portalMode,
        string $status,
        ?array $requestPayload,
        ?array $responsePayload,
        ?string $errorMessage,
    ): void {
        ZatcaSyncLog::create([
            'document_type'    => $docType,
            'document_id'      => $docId,
            'branch_id'        => $branchId,
            'portal_mode'      => $portalMode,
            'status'           => $status,
            'request_payload'  => $requestPayload,
            'response_payload' => $responsePayload,
            'error_message'    => $errorMessage,
            'user_id'          => Auth::id(),
        ]);
    }

    private function findActivePhase2Unit(int $businessId, int $branchId, ?int $egsUnitId = null): ?ZatcaEgsUnit
    {
        if ($egsUnitId !== null) {
            $unit = ZatcaEgsUnit::where('id', $egsUnitId)->first();
            if (! $unit) {
                throw new DomainException("وحدة EGS المحددة ({$egsUnitId}) غير موجودة.");
            }
            if ((int) $unit->business_id !== $businessId || (int) $unit->branch_id !== $branchId) {
                throw new DomainException('رفض عزل المنشآت/الفروع: وحدة EGS المحددة لا تتبع منشأة أو فرع المستند.');
            }
            if (! $unit->is_active) {
                throw new DomainException('وحدة EGS المحددة معطّلة.');
            }

            return $unit;
        }

        $units = ZatcaEgsUnit::where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->with('currentProductionCertificate')
            ->orderByRaw('CASE WHEN onboarding_status = ? THEN 0 ELSE 1 END', [ZatcaEgsUnit::STATUS_ACTIVE])
            ->orderByDesc('id')
            ->get();

        foreach ($units as $unit) {
            $cert = $unit->currentProductionCertificate;
            if (
                $cert
                && $cert->status === ZatcaEgsCertificate::STATUS_ACTIVE
                && (string) $cert->portal_mode === (string) $unit->portal_mode
                && ($cert->expires_at === null || $cert->expires_at->isFuture())
            ) {
                return $unit;
            }
        }

        return null;
    }

    private function formatPhase2SyncMessage(string $docNumber, ZatcaDocument $zatcaDoc): string
    {
        if (in_array($zatcaDoc->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true)) {
            return "تمت مزامنة المستند ({$docNumber}) مع ZATCA بنجاح ({$zatcaDoc->status}).";
        }

        if ($zatcaDoc->status === ZatcaDocument::STATUS_UNCERTAIN) {
            return "المستند ({$docNumber}) في حالة غير مؤكدة (uncertain) ويتطلب مصالحة يدوية عبر reconcileUncertain().";
        }

        return $zatcaDoc->error_message ?: "تعذرت مزامنة المستند ({$docNumber}) مع ZATCA ({$zatcaDoc->status}).";
    }
}
