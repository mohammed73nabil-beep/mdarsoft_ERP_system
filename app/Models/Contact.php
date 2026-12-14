<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contact extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'title',
        'name',
        'middle_name',
        'last_name',
        'business_name',
        'code',
        'phone',
        'phone_alt',
        'landline',
        'email',
        'address',
        'address_line_2',
        'city',
        'state',
        'country',
        'zip_code',
        'dob',
        'tax_number',
        'contact_group_id',
        'representative_id',
        'selling_price_group_id',
        'pay_term_number',
        'pay_term_type',
        'credit_limit',
        'opening_balance',
        'opening_balance_type',
        'custom_field1',
        'custom_field2',
        'custom_field3',
        'custom_field4',
        'next_visit_date',
        'next_visit_notes',
        'last_visit_date',
        'last_visit_branch_id',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'credit_limit'    => 'decimal:4',
        'opening_balance' => 'decimal:4',
        'is_active'       => 'boolean',
        'pay_term_number' => 'integer',
        'dob'             => 'date',
        'next_visit_date' => 'date',
        'last_visit_date' => 'date',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ContactGroup::class, 'contact_group_id');
    }

    public function representative(): BelongsTo
    {
        return $this->belongsTo(Representative::class);
    }

    public function sellingPriceGroup(): BelongsTo
    {
        return $this->belongsTo(SellingPriceGroup::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(ContactLedgerEntry::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function saleOrders(): HasMany
    {
        return $this->hasMany(SaleOrder::class);
    }

    public function saleReturns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function saleDrafts(): HasMany
    {
        return $this->hasMany(SaleDraft::class);
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class, 'supplier_id');
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(ContactVisit::class);
    }

    public function lastVisitBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'last_visit_branch_id');
    }

    public function isCustomer(): bool
    {
        return in_array($this->type, ['customer', 'both'], true);
    }

    public function isSupplier(): bool
    {
        return in_array($this->type, ['supplier', 'both'], true);
    }

    /**
     * Net balance in sub-ledger.
     * Customers: positive = receivable (owe us).
     * Suppliers: positive = payable (we owe them).
     */
    public function getBalanceAttribute(): float
    {
        $sumDebit = (float) $this->ledgerEntries()->sum('debit');
        $sumCredit = (float) $this->ledgerEntries()->sum('credit');

        if ($this->type === 'customer') {
            return $sumDebit - $sumCredit;
        }

        if ($this->type === 'supplier') {
            return $sumCredit - $sumDebit;
        }

        // Both: net receivable / payable
        return $sumDebit - $sumCredit;
    }

    protected static function booted(): void
    {
        static::created(function (Contact $contact): void {
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($contact): void {
                $typeLabel = match ($contact->type) {
                    'customer' => 'عميل',
                    'supplier' => 'مورد',
                    default => 'عميل ومورد',
                };
                $route = $contact->type === 'supplier'
                    ? "/contacts/suppliers/{$contact->id}"
                    : "/contacts/customers/{$contact->id}";
                $perm = $contact->type === 'supplier' ? 'contacts.suppliers.view' : 'contacts.customers.view';

                event(new \App\Events\ErpDomainEvent(
                    eventKey: 'contact.created',
                    variables: [
                        'contact_name' => $contact->name,
                        'contact_type' => $typeLabel,
                        'phone' => $contact->phone ?? '',
                    ],
                    branchId: null,
                    actionUrl: $route,
                    requiredPermission: $perm,
                    type: 'info',
                    dedupKey: "contact.created:{$contact->id}",
                ));
            });
        });
    }
}
