<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('client_type', 32)->default('our_business')->after('cost');
            $table->decimal('client_payment_amount', 14, 2)->nullable()->after('client_type');
            $table->decimal('company_payment_amount', 14, 2)->nullable()->after('client_payment_amount');
            $table->string('payment_status', 24)->default('unpaid')->after('company_payment_amount');
            $table->string('contract_status', 24)->default('not_prepared')->after('payment_status');
            $table->string('act_status', 24)->default('not_prepared')->after('contract_status');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'client_type',
                'client_payment_amount',
                'company_payment_amount',
                'payment_status',
                'contract_status',
                'act_status',
            ]);
        });
    }
};
