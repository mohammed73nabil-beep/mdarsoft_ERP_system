<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\FiscalYear;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestLine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseRequestService
{
    public function __construct(
        private readonly DocumentSequenceService $sequenceService
    ) {}

    /**
     * إنشاء طلبية شراء جديدة (وثيقة تعاقدية أولية لا تنشئ قيوداً ولا حركات مخزنية ولا ذمة مورد)
     */
    public function create(array $data): PurchaseRequest
    {
        return DB::transaction(function () use ($data) {
            $fiscalYearId = $data['fiscal_year_id'] ?? null;
            if (! $fiscalYearId) {
                $fiscalYear = FiscalYear::where('status', 'open')->first();
                if (! $fiscalYear) {
                    throw new ClosedFiscalYearException('لا توجد سنة مالية مفتوحة.');
                }
                $fiscalYearId = $fiscalYear->id;
            } else {
                $fiscalYear = FiscalYear::find($fiscalYearId);
                if (! $fiscalYear || $fiscalYear->status === 'closed') {
                    throw new ClosedFiscalYearException('لا يمكن إنشاء طلبية شراء في سنة مالية مغلقة.');
                }
            }

            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('طلبية الشراء يجب أن تحتوي على سطر واحد على الأقل.');
            }

            $requestNumber = $data['request_number'] ?? null;
            if (! $requestNumber) {
                $requestNumber = $this->sequenceService->getNextNumber(
                    $data['branch_id'],
                    $fiscalYearId,
                    'PR'
                );
            }

            $purchaseRequest = PurchaseRequest::create([
                'request_number'      => $requestNumber,
                'date'                => $data['date'],
                'delivery_date'       => $data['delivery_date'] ?? null,
                'supplier_id'         => $data['supplier_id'],
                'branch_id'           => $data['branch_id'],
                'warehouse_id'        => $data['warehouse_id'],
                'fiscal_year_id'      => $fiscalYearId,
                'status'              => 'ordered',
                'payment_term_number' => $data['payment_term_number'] ?? null,
                'payment_term_type'   => $data['payment_term_type'] ?? null,
                'shipping_details'    => $data['shipping_details'] ?? null,
                'shipping_address'    => $data['shipping_address'] ?? null,
                'shipping_charges'    => (float) ($data['shipping_charges'] ?? 0),
                'shipping_status'     => $data['shipping_status'] ?? null,
                'delivered_to'        => $data['delivered_to'] ?? null,
                'shipping_documents'  => $data['shipping_documents'] ?? null,
                'document'            => $data['document'] ?? null,
                'notes'               => $data['notes'] ?? null,
                'cost_center_id'      => $data['cost_center_id'] ?? null,
                'created_by'          => Auth::id(),
            ]);

            foreach ($data['lines'] as $line) {
                $qty = (float) $line['quantity'];
                $cost = (float) $line['unit_cost'];
                $discountPct = (float) ($line['discount_percent'] ?? 0);
                $taxAmount = (float) ($line['tax_amount'] ?? 0);

                $subtotal = $qty * $cost;
                $discAmt = round($subtotal * $discountPct / 100, 4);
                $lineTotal = round(max(0, $subtotal - $discAmt) + $taxAmount, 4);

                PurchaseRequestLine::create([
                    'purchase_request_id' => $purchaseRequest->id,
                    'product_id'          => $line['product_id'],
                    'variation_id'        => $line['variation_id'] ?? null,
                    'quantity'            => $qty,
                    'unit_cost'           => $cost,
                    'discount_percent'    => $discountPct,
                    'tax_id'              => $line['tax_id'] ?? null,
                    'tax_amount'          => $taxAmount,
                    'line_total'          => $lineTotal,
                ]);
            }

            return $purchaseRequest->load(['lines.product', 'lines.variation', 'supplier', 'branch', 'warehouse']);
        });
    }

    /**
     * تعديل طلبية الشراء (مادامت لم تُحوَّل جزئياً أو كلياً)
     */
    public function update(PurchaseRequest $request, array $data): PurchaseRequest
    {
        if ($request->status !== 'ordered') {
            throw new InvalidArgumentException('لا يمكن تعديل طلبية شراء تم تحويلها أو إلغاؤها.');
        }

        // تحقق إضافي: هل توجد فواتير مرتبطة؟
        if ($request->purchaseOrders()->where('status', '!=', 'cancelled')->exists()) {
            throw new InvalidArgumentException('لا يمكن تعديل طلبية شراء مرتبطة بفاتورة شراء قائمة.');
        }

        return DB::transaction(function () use ($request, $data) {
            $fiscalYearId = $data['fiscal_year_id'] ?? $request->fiscal_year_id;
            $fiscalYear = FiscalYear::find($fiscalYearId);
            if (! $fiscalYear || $fiscalYear->status === 'closed') {
                throw new ClosedFiscalYearException('لا يمكن تعديل طلبية شراء في سنة مالية مغلقة.');
            }

            if (empty($data['lines']) || count($data['lines']) === 0) {
                throw new InvalidArgumentException('طلبية الشراء يجب أن تحتوي على سطر واحد على الأقل.');
            }

            $request->update([
                'date'                => $data['date'] ?? $request->date,
                'delivery_date'       => $data['delivery_date'] ?? $request->delivery_date,
                'supplier_id'         => $data['supplier_id'] ?? $request->supplier_id,
                'branch_id'           => $data['branch_id'] ?? $request->branch_id,
                'warehouse_id'        => $data['warehouse_id'] ?? $request->warehouse_id,
                'fiscal_year_id'      => $fiscalYearId,
                'payment_term_number' => $data['payment_term_number'] ?? $request->payment_term_number,
                'payment_term_type'   => $data['payment_term_type'] ?? $request->payment_term_type,
                'shipping_details'    => $data['shipping_details'] ?? $request->shipping_details,
                'shipping_address'    => $data['shipping_address'] ?? $request->shipping_address,
                'shipping_charges'    => isset($data['shipping_charges']) ? (float) $data['shipping_charges'] : $request->shipping_charges,
                'shipping_status'     => $data['shipping_status'] ?? $request->shipping_status,
                'delivered_to'        => $data['delivered_to'] ?? $request->delivered_to,
                'shipping_documents'  => $data['shipping_documents'] ?? $request->shipping_documents,
                'document'            => $data['document'] ?? $request->document,
                'notes'               => $data['notes'] ?? $request->notes,
                'cost_center_id'      => $data['cost_center_id'] ?? $request->cost_center_id,
            ]);

            // استبدال الأسطر
            $request->lines()->delete();

            foreach ($data['lines'] as $line) {
                $qty = (float) $line['quantity'];
                $cost = (float) $line['unit_cost'];
                $discountPct = (float) ($line['discount_percent'] ?? 0);
                $taxAmount = (float) ($line['tax_amount'] ?? 0);

                $subtotal = $qty * $cost;
                $discAmt = round($subtotal * $discountPct / 100, 4);
                $lineTotal = round(max(0, $subtotal - $discAmt) + $taxAmount, 4);

                PurchaseRequestLine::create([
                    'purchase_request_id' => $request->id,
                    'product_id'          => $line['product_id'],
                    'variation_id'        => $line['variation_id'] ?? null,
                    'quantity'            => $qty,
                    'unit_cost'           => $cost,
                    'discount_percent'    => $discountPct,
                    'tax_id'              => $line['tax_id'] ?? null,
                    'tax_amount'          => $taxAmount,
                    'line_total'          => $lineTotal,
                ]);
            }

            return $request->fresh(['lines.product', 'lines.variation', 'supplier', 'branch', 'warehouse']);
        });
    }

    /**
     * حذف طلبية الشراء (مادامت لم تُحوَّل)
     */
    public function delete(PurchaseRequest $request): void
    {
        if ($request->status !== 'ordered') {
            throw new InvalidArgumentException('لا يمكن حذف طلبية شراء تم تحويلها جزئياً أو كلياً.');
        }

        if ($request->purchaseOrders()->where('status', '!=', 'cancelled')->exists()) {
            throw new InvalidArgumentException('لا يمكن حذف طلبية شراء مرتبطة بفاتورة شراء قائمة.');
        }

        $request->delete();
    }
}

