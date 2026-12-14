<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Account 5500: فروق التقريب (Rounding Differences) under Expenses
        $expenseParent = DB::table('accounts')->where('code', '5')->first();
        $exists5500 = DB::table('accounts')->where('code', '5500')->exists();
        if (!$exists5500) {
            DB::table('accounts')->insert([
                'code' => '5500',
                'name' => 'فروق التقريب',
                'name_ar' => 'فروق التقريب',
                'name_en' => 'Rounding Differences',
                'type' => 'expense',
                'nature' => 'debit',
                'level' => 2,
                'parent_id' => $expenseParent ? $expenseParent->id : null,
                'is_parent' => false,
                'is_header' => false,
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Account 2300: أوراق دفع بديل (Notes Payable Alt) under Current Liabilities 21
        $liabilitiesParent = DB::table('accounts')->where('code', '21')->first();
        $exists2300 = DB::table('accounts')->where('code', '2300')->exists();
        if (!$exists2300) {
            DB::table('accounts')->insert([
                'code' => '2300',
                'name' => 'أوراق دفع',
                'name_ar' => 'أوراق دفع',
                'name_en' => 'Notes Payable Alt',
                'type' => 'liability',
                'nature' => 'credit',
                'level' => 3,
                'parent_id' => $liabilitiesParent ? $liabilitiesParent->id : null,
                'is_parent' => false,
                'is_header' => false,
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('accounts')->whereIn('code', ['5500', '2300'])->delete();
    }
};
