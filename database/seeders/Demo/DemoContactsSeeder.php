<?php

namespace Database\Seeders\Demo;

use App\Models\Contact;
use Illuminate\Database\Seeder;

class DemoContactsSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $isCredit = $i % 2 === 0;
            Contact::firstOrCreate(
                ['code' => sprintf('DEMO-CUS-%03d', $i)],
                [
                    'type'          => 'customer',
                    'name'          => "عميل تجريبي رقم {$i}",
                    'phone'         => sprintf('0500001%03d', $i),
                    'email'         => "customer{$i}@demo.local",
                    'address'       => 'الرياض - حي الملز',
                    'tax_number'    => $isCredit ? sprintf('300000000001%03d', $i) : null,
                    'credit_limit'  => $isCredit ? ($i * 1000) : 0,
                    'is_active'     => true,
                ]
            );
        }

        for ($i = 1; $i <= 10; $i++) {
            Contact::firstOrCreate(
                ['code' => sprintf('DEMO-SUP-%03d', $i)],
                [
                    'type'            => 'supplier',
                    'name'            => "مورد تقنية تجريبي {$i}",
                    'phone'           => sprintf('0550002%03d', $i),
                    'email'           => "supplier{$i}@demo.local",
                    'address'         => 'جدة - حي الروضة',
                    'tax_number'      => sprintf('310000000002%03d', $i),
                    'pay_term_number' => $i % 2 === 0 ? 30 : 15,
                    'pay_term_type'   => 'days',
                    'is_active'       => true,
                ]
            );
        }
    }
}
