<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VariationTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    public function values(): HasMany
    {
        return $this->hasMany(VariationTemplateValue::class, 'variation_template_id');
    }

    /**
     * Determine if this template or any of its values is currently used in products.
     */
    public function isUsedInProducts(): bool
    {
        $valueNames = $this->values()->pluck('value')->filter()->toArray();
        if (empty($valueNames)) {
            return ProductVariation::where('name', 'like', "%{$this->name}%")->exists();
        }

        return ProductVariation::where(function ($q) use ($valueNames) {
            foreach ($valueNames as $val) {
                $q->orWhere('name', 'like', "%{$val}%");
            }
        })->exists();
    }
}
