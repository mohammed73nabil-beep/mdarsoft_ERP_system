<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('contacts', 'title')) {
                $table->string('title', 50)->nullable()->after('type');
            }
            if (! Schema::hasColumn('contacts', 'middle_name')) {
                $table->string('middle_name', 100)->nullable()->after('name');
            }
            if (! Schema::hasColumn('contacts', 'last_name')) {
                $table->string('last_name', 100)->nullable()->after('middle_name');
            }
            if (! Schema::hasColumn('contacts', 'business_name')) {
                $table->string('business_name', 191)->nullable()->after('last_name');
            }
            if (! Schema::hasColumn('contacts', 'landline')) {
                $table->string('landline', 30)->nullable()->after('phone_alt');
            }
            if (! Schema::hasColumn('contacts', 'address_line_2')) {
                $table->text('address_line_2')->nullable()->after('address');
            }
            if (! Schema::hasColumn('contacts', 'city')) {
                $table->string('city', 100)->nullable()->after('address_line_2');
            }
            if (! Schema::hasColumn('contacts', 'state')) {
                $table->string('state', 100)->nullable()->after('city');
            }
            if (! Schema::hasColumn('contacts', 'country')) {
                $table->string('country', 100)->nullable()->after('state');
            }
            if (! Schema::hasColumn('contacts', 'zip_code')) {
                $table->string('zip_code', 30)->nullable()->after('country');
            }
            if (! Schema::hasColumn('contacts', 'dob')) {
                $table->date('dob')->nullable()->after('zip_code');
            }
            if (! Schema::hasColumn('contacts', 'pay_term_number')) {
                $table->integer('pay_term_number')->nullable()->after('selling_price_group_id');
            }
            if (! Schema::hasColumn('contacts', 'pay_term_type')) {
                $table->string('pay_term_type', 20)->nullable()->after('pay_term_number');
            }
            if (! Schema::hasColumn('contacts', 'custom_field1')) {
                $table->string('custom_field1', 191)->nullable()->after('opening_balance_type');
            }
            if (! Schema::hasColumn('contacts', 'custom_field2')) {
                $table->string('custom_field2', 191)->nullable()->after('custom_field1');
            }
            if (! Schema::hasColumn('contacts', 'custom_field3')) {
                $table->string('custom_field3', 191)->nullable()->after('custom_field2');
            }
            if (! Schema::hasColumn('contacts', 'custom_field4')) {
                $table->string('custom_field4', 191)->nullable()->after('custom_field3');
            }
            if (! Schema::hasColumn('contacts', 'next_visit_date')) {
                $table->date('next_visit_date')->nullable()->after('custom_field4');
            }
            if (! Schema::hasColumn('contacts', 'next_visit_notes')) {
                $table->text('next_visit_notes')->nullable()->after('next_visit_date');
            }
            if (! Schema::hasColumn('contacts', 'last_visit_date')) {
                $table->date('last_visit_date')->nullable()->after('next_visit_notes');
            }
            if (! Schema::hasColumn('contacts', 'last_visit_branch_id')) {
                $table->foreignId('last_visit_branch_id')->nullable()->after('last_visit_date')->constrained('branches')->nullOnDelete();
            }

            $table->index(['next_visit_date'], 'contacts_next_visit_date_index');
        });

        if (! Schema::hasTable('contact_visits')) {
            Schema::create('contact_visits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('representative_id')->nullable()->constrained('representatives')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('visited')->default(false);
                $table->date('visit_date')->nullable();
                $table->text('visit_notes')->nullable();
                $table->date('next_visit_date')->nullable();
                $table->text('next_visit_notes')->nullable();
                $table->unsignedInteger('follow_up_interval')->nullable();
                $table->string('follow_up_unit', 20)->nullable();
                $table->timestamps();

                $table->index(['contact_id', 'visit_date'], 'contact_visits_contact_date_idx');
                $table->index(['next_visit_date'], 'contact_visits_next_date_idx');
                $table->index(['branch_id', 'next_visit_date'], 'contact_visits_branch_next_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_visits');

        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'last_visit_branch_id')) {
                $table->dropForeign(['last_visit_branch_id']);
            }
            $table->dropIndex('contacts_next_visit_date_index');

            $cols = array_filter([
                'title',
                'middle_name',
                'last_name',
                'business_name',
                'landline',
                'address_line_2',
                'city',
                'state',
                'country',
                'zip_code',
                'dob',
                'pay_term_number',
                'pay_term_type',
                'custom_field1',
                'custom_field2',
                'custom_field3',
                'custom_field4',
                'next_visit_date',
                'next_visit_notes',
                'last_visit_date',
                'last_visit_branch_id',
            ], fn (string $col) => Schema::hasColumn('contacts', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
