<?php

namespace Database\Factories;

use App\Models\VariationTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VariationTemplate>
 */
class VariationTemplateFactory extends Factory
{
    protected $model = VariationTemplate::class;

    public function definition(): array
    {
        return [
            'name' => fake()->word() . ' ' . fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
