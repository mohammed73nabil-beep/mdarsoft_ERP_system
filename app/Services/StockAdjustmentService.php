<?php

namespace App\Services;

use App\Models\ProductSerial;
use App\Models\SerialEvent;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockAdjustmentService
{
    public function __construct(
        protected StockService $stockService,
        protected SerialStateMachine $serialStateMachine,
        protected AccountingService $accountingService,
    ) {}

    /**
     * Post a stock adjustment voucher.
     */
    public function post(StockAdjustment $adjustment): StockAdjustment
    {
        return DB::transaction(function () use ($adjustment) {
            $lockedAdjustment = StockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();

            if ($lockedAdjustment->status !== 'draft') {
                throw new RuntimeException("Cannot post adjustment with status '{$lockedAdjustment->status}'. Must be draft.");
            }

            $lockedAdjustment->load('lines.product');

            if ($lockedAdjustment->lines->isEmpty()) {
                throw new InvalidArgumentException('Adjustment must have at least one line.');
            }

            foreach ($lockedAdjustment->lines as $line) {
                $product = $line->product;
                $cost = (float) $line->unit_cost;
                $direction = $line->direction;

                if ($direction === 'in') {
                    if ($product->tracking_type === 'serial') {
                        if (!$line->serial_id) {
                            throw new InvalidArgumentException("Serial ID required for line {$line->id}.");
                        }

                        /** @var ProductSerial $serial */
                        $serial = ProductSerial::whereKey($line->serial_id)->lockForUpdate()->firstOrFail();

                        if ((int) $serial->product_id !== (int) $line->product_id) {
                            throw new InvalidArgumentException("السيريال ({$serial->serial_number}) لا يتبع المنتج المحدد.");
                        }
                        if ((int) ($serial->variation_id ?? 0) !== (int) ($line->variation_id ?? 0)) {
                            throw new InvalidArgumentException("السيريال ({$serial->serial_number}) لا يتبع السمة المحددة.");
                        }

                        if ($serial->status === 'in_stock') {
                            $netQty = (float) StockMovement::where('serial_id', $serial->id)
                                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN quantity ELSE -quantity END), 0) as net")
                                ->value('net');

                            if ($netQty > 0) {
                                throw new InvalidArgumentException("السيريال ({$serial->serial_number}) موجود بالفعل في المخزون ولا يمكن إضافته مرتين.");
                            }

                            $serial->update([
                                'warehouse_id' => $lockedAdjustment->warehouse_id,
                                'cost_price'   => $cost > 0 ? $cost : $serial->cost_price,
                            ]);

                            SerialEvent::create([
                                'serial_id'         => $serial->id,
                                'event_type'        => 'adjusted',
                                'from_warehouse_id' => null,
                                'to_warehouse_id'   => $lockedAdjustment->warehouse_id,
                                'from_status'       => 'in_stock',
                                'to_status'         => 'in_stock',
                                'reference_type'    => 'StockAdjustment',
                                'reference_id'      => $lockedAdjustment->id,
                                'unit_cost'         => $cost,
                                'notes'             => "Adjustment #{$lockedAdjustment->adjustment_number}",
                                'created_by'        => Auth::id(),
                            ]);
                        } else {
                            $this->serialStateMachine->transition(
                                $serial,
                                'in_stock',
                                [
                                    'event_type'             => 'adjusted',
                                    'is_approved_adjustment' => true,
                                    'reference_type'         => 'StockAdjustment',
                                    'reference_id'           => $lockedAdjustment->id,
                                    'to_warehouse_id'        => $lockedAdjustment->warehouse_id,
                                    'warehouse_id'           => $lockedAdjustment->warehouse_id,
                                    'unit_cost'              => $cost,
                                    'notes'                  => "Adjustment #{$lockedAdjustment->adjustment_number}",
                                ]
                            );

                            if ($cost > 0) {
                                $serial->update(['cost_price' => $cost]);
                            }
                        }

                        $this->stockService->recordIn(
                            productId: $line->product_id,
                            variationId: $line->variation_id,
                            warehouseId: $lockedAdjustment->warehouse_id,
                            quantity: 1,
                            unitCost: $cost,
                            movementType: 'adjust_in',
                            referenceType: 'StockAdjustment',
                            referenceId: $lockedAdjustment->id,
                            serialId: $line->serial_id,
                            fiscalYearId: $lockedAdjustment->fiscal_year_id,
                            createdBy: Auth::id(),
                            notes: "Adjustment #{$lockedAdjustment->adjustment_number}"
                        );
                    } else {
                        $this->stockService->recordIn(
                            productId: $line->product_id,
                            variationId: $line->variation_id,
                            warehouseId: $lockedAdjustment->warehouse_id,
                            quantity: $line->adjusted_quantity,
                            unitCost: $cost,
                            movementType: 'adjust_in',
                            referenceType: 'StockAdjustment',
                            referenceId: $lockedAdjustment->id,
                            serialId: null,
                            fiscalYearId: $lockedAdjustment->fiscal_year_id,
                            createdBy: Auth::id(),
                            notes: "Adjustment #{$lockedAdjustment->adjustment_number}"
                        );
                    }
                } elseif ($direction === 'out') {
                    if ($product->tracking_type === 'serial') {
                        if (!$line->serial_id) {
                            throw new InvalidArgumentException("Serial ID required for line {$line->id}.");
                        }

                        /** @var ProductSerial $serial */
                        $serial = ProductSerial::whereKey($line->serial_id)->lockForUpdate()->firstOrFail();

                        if ((int) $serial->product_id !== (int) $line->product_id) {
                            throw new InvalidArgumentException("السيريال ({$serial->serial_number}) لا يتبع المنتج المحدد.");
                        }
                        if ((int) ($serial->variation_id ?? 0) !== (int) ($line->variation_id ?? 0)) {
                            throw new InvalidArgumentException("السيريال ({$serial->serial_number}) لا يتبع السمة المحددة.");
                        }
                        if ($serial->status !== 'in_stock') {
                            throw new InvalidArgumentException("السيريال ({$serial->serial_number}) ليس في المخزون حالياً (الحالة: {$serial->status}).");
                        }
                        if ((int) $serial->warehouse_id !== (int) $lockedAdjustment->warehouse_id) {
                            throw new InvalidArgumentException("السيريال ({$serial->serial_number}) غير موجود في المستودع المحدد.");
                        }

                        $this->serialStateMachine->transition(
                            $serial,
                            'damaged',
                            [
                                'event_type'     => 'adjusted',
                                'reference_type' => 'StockAdjustment',
                                'reference_id'   => $lockedAdjustment->id,
                                'warehouse_id'   => $lockedAdjustment->warehouse_id,
                                'unit_cost'      => $cost,
                                'notes'          => "Adjustment #{$lockedAdjustment->adjustment_number}",
                            ]
                        );

                        $this->stockService->recordOut(
                            productId: $line->product_id,
                            variationId: $line->variation_id,
                            warehouseId: $lockedAdjustment->warehouse_id,
                            quantity: 1,
                            unitCost: $cost,
                            movementType: 'adjust_out',
                            referenceType: 'StockAdjustment',
                            referenceId: $lockedAdjustment->id,
                            serialId: $line->serial_id,
                            fiscalYearId: $lockedAdjustment->fiscal_year_id,
                            createdBy: Auth::id(),
                            notes: "Adjustment #{$lockedAdjustment->adjustment_number}"
                        );
                    } else {
                        $this->stockService->recordOut(
                            productId: $line->product_id,
                            variationId: $line->variation_id,
                            warehouseId: $lockedAdjustment->warehouse_id,
                            quantity: $line->adjusted_quantity,
                            unitCost: $cost,
                            movementType: 'adjust_out',
                            referenceType: 'StockAdjustment',
                            referenceId: $lockedAdjustment->id,
                            serialId: null,
                            fiscalYearId: $lockedAdjustment->fiscal_year_id,
                            createdBy: Auth::id(),
                            notes: "Adjustment #{$lockedAdjustment->adjustment_number}"
                        );
                    }
                }
            }

            $lockedAdjustment->status = 'posted';
            $lockedAdjustment->save();

            // Phase D2: post stock adjustment journal entry
            $this->accountingService->postStockAdjustment($lockedAdjustment->fresh(['lines.product']));

            return $lockedAdjustment;
        });
    }
}
