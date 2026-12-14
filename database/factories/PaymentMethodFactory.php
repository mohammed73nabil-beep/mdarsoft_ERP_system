<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\PaymentMethod;
use App\Support\AccountCodes;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        return [
            'name' => 'نقدي',
            'type' => 'cash',
            'account_id' => Account::where('code', AccountCodes::CASH)->value('id')
                ?? Account::where('is_header', false)->value('id')
                ?? Account::factory(),
            'is_active' => true,
        ];
    }
}
