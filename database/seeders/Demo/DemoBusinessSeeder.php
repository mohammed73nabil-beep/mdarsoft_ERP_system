<?php

namespace Database\Seeders\Demo;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Currency;
use App\Models\FiscalYear;
use App\Models\Treasury;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class DemoBusinessSeeder extends Seeder
{
    public function run(): void
    {
        Currency::firstOrCreate(
            ['code' => 'SAR'],
            ['name' => 'ريال سعودي', 'symbol' => 'ر.س', 'decimal_places' => 2, 'is_default' => true]
        );

        $business = Business::firstOrCreate(
            ['name' => 'شركة النخبة للاتصالات والتقنية'],
            [
                'name_en'             => 'Elite Telecom & Tech Co.',
                'tax_number'          => '310000000000003',
                'commercial_register' => '1010999001',
                'phone'               => '0110000001',
                'email'               => 'demo@elite-tech.local',
                'address'             => 'المملكة العربية السعودية - الرياض - طريق الملك فهد',
                'decimal_places'      => 2,
            ]
        );

        $mainBranch = Branch::firstOrCreate(
            ['code' => 'ELITE-MAIN'],
            [
                'business_id' => $business->id,
                'name'        => 'الفرع الرئيسي - الرياض',
                'address'     => 'الرياض - حي العليا',
                'phone'       => '0110000002',
                'is_active'   => true,
            ]
        );

        $secondBranch = Branch::firstOrCreate(
            ['code' => 'ELITE-JED'],
            [
                'business_id' => $business->id,
                'name'        => 'فرع جدة',
                'address'     => 'جدة - طريق التحلية',
                'phone'       => '0120000003',
                'is_active'   => true,
            ]
        );

        Warehouse::firstOrCreate(
            ['code' => 'WH-ELITE-MAIN'],
            ['branch_id' => $mainBranch->id, 'name' => 'المخزن الرئيسي - الرياض', 'is_default' => true, 'is_active' => true]
        );

        Warehouse::firstOrCreate(
            ['code' => 'WH-ELITE-JED'],
            ['branch_id' => $secondBranch->id, 'name' => 'مخزن فرع جدة', 'is_default' => true, 'is_active' => true]
        );

        FiscalYear::firstOrCreate(
            ['business_id' => $business->id, 'start_date' => '2026-01-01'],
            ['name' => 'السنة المالية 2026', 'end_date' => '2026-12-31', 'status' => 'open']
        );

        $cashAccount = Account::where('code', '1111')->first() ?? Account::first();
        $bankAccount = Account::where('code', '1112')->first() ?? $cashAccount;

        if ($cashAccount) {
            Treasury::firstOrCreate(
                ['branch_id' => $mainBranch->id, 'name' => 'خزينة النخبة الرئيسية'],
                ['account_id' => $cashAccount->id, 'is_default' => true, 'is_active' => true]
            );
        }

        if ($bankAccount) {
            BankAccount::firstOrCreate(
                ['account_number' => 'SA9900000000000000000099', 'branch_id' => $mainBranch->id],
                ['bank_name' => 'مصرف الراجحي (تجريبي)', 'account_id' => $bankAccount->id, 'is_active' => true]
            );
        }
    }
}
