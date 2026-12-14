<?php

namespace App\Models;

use App\Support\AccountCodes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingSetting extends Model
{
    protected $fillable = [
        'key',
        'account_id',
        'updated_by',
    ];

    /**
     * Mapping from setting key to default AccountCodes constant.
     */
    public const DEFAULT_CODE_MAP = [
        'cash'                  => AccountCodes::CASH,
        'bank'                  => AccountCodes::BANK,
        'network'               => AccountCodes::NETWORK,
        'ar'                    => AccountCodes::AR,
        'inventory'             => AccountCodes::INVENTORY,
        'input_tax'             => AccountCodes::INPUT_TAX,
        'notes_receivable'      => AccountCodes::NOTES_RECEIVABLE,
        'ap'                    => AccountCodes::AP,
        'notes_payable'         => AccountCodes::NOTES_PAYABLE,
        'output_tax'            => AccountCodes::OUTPUT_TAX,
        'opening_balances'      => AccountCodes::OPENING_BALANCES,
        'sales_revenue'         => AccountCodes::SALES_REVENUE,
        'other_revenue'         => AccountCodes::OTHER_REVENUE,
        'inventory_gain'        => AccountCodes::INVENTORY_GAIN,
        'cogs'                  => AccountCodes::COGS,
        'purchase_cost_variance'=> AccountCodes::PURCHASE_COST_VARIANCE,
        'damaged_loss'          => AccountCodes::DAMAGED_LOSS,
        'inventory_loss'        => AccountCodes::INVENTORY_LOSS,
        'rounding_diff'         => AccountCodes::ROUNDING_DIFF,
    ];

    public const CODE_TO_KEY_MAP = [
        AccountCodes::CASH                   => 'cash',
        AccountCodes::BANK                   => 'bank',
        AccountCodes::NETWORK                => 'network',
        AccountCodes::AR                     => 'ar',
        AccountCodes::INVENTORY              => 'inventory',
        AccountCodes::INPUT_TAX              => 'input_tax',
        AccountCodes::NOTES_RECEIVABLE       => 'notes_receivable',
        AccountCodes::AP                     => 'ap',
        AccountCodes::NOTES_PAYABLE          => 'notes_payable',
        AccountCodes::OUTPUT_TAX             => 'output_tax',
        AccountCodes::OPENING_BALANCES       => 'opening_balances',
        AccountCodes::SALES_REVENUE          => 'sales_revenue',
        AccountCodes::OTHER_REVENUE          => 'other_revenue',
        AccountCodes::INVENTORY_GAIN         => 'inventory_gain',
        AccountCodes::COGS                   => 'cogs',
        AccountCodes::PURCHASE_COST_VARIANCE => 'purchase_cost_variance',
        AccountCodes::DAMAGED_LOSS           => 'damaged_loss',
        AccountCodes::INVENTORY_LOSS         => 'inventory_loss',
        AccountCodes::ROUNDING_DIFF          => 'rounding_diff',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
