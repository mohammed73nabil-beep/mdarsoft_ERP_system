<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'value',
        'priority',
        'branch_id',
        'brand_id',
        'category_id',
        'selling_price_group_id',
        'applies_to',
        'target_id',
        'start_date',
        'end_date',
        'min_amount',
        'is_active',
        'applicable_in_cg',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'priority' => 'integer',
        'min_amount' => 'decimal:4',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'applicable_in_cg' => 'boolean',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function sellingPriceGroup()
    {
        return $this->belongsTo(SellingPriceGroup::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'target_id');
    }
}
