<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('billing_style')->default('contract_based')->after('category');
            $table->decimal('agency_fee_percentage', 5, 2)->default(20.00)->after('billing_style');
            $table->boolean('include_retirement_contribution')->default(true)->after('agency_fee_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['billing_style', 'agency_fee_percentage', 'include_retirement_contribution']);
        });
    }
};
