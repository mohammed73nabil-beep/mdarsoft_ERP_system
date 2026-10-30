<?php

namespace Database\Factories;

use App\Models\VariationTemplate;
use App\Models\VariationTemplateValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VariationTemplateValue>
 */
class VariationTemplateValueFactory extends Factory
{
    protected $model = VariationTemplateValue::class;

    public function definition(): array
    {
        return [
            'variation_template_id' => VariationTemplate::factory(),
            'value'                 => $this->faker->word(),
        ];
    }
}
