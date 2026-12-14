<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialStatementItem extends Model
{
    protected $fillable = [
        'statement_type',
        'name',
        'item_type',
        'account_ids',
        'formula_json',
        'sort_order',
    ];

    protected $casts = [
        'account_ids'  => 'array',
        'formula_json' => 'array',
        'sort_order'   => 'integer',
    ];
}
