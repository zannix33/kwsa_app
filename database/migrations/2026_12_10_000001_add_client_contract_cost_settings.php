<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->boolean('contract_cost_config_enabled')->default(false);
            foreach (['ncr', 'provincial'] as $region) {
                $table->decimal($region.'_sss_premium', 10, 2)->default($region === 'ncr' ? 2400 : 1900);
                $table->decimal($region.'_ecc_contribution', 10, 2)->default(30);
                $table->decimal($region.'_philhealth_rate', 6, 3)->default(2.5);
                $table->decimal($region.'_pagibig_fund', 10, 2)->default(200);
                $table->decimal($region.'_uniform_allowance', 10, 2)->default(100);
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $columns = ['contract_cost_config_enabled'];
            foreach (['ncr', 'provincial'] as $region) {
                foreach (['sss_premium','ecc_contribution','philhealth_rate','pagibig_fund','uniform_allowance'] as $field) {
                    $columns[] = $region.'_'.$field;
                }
            }
            $table->dropColumn($columns);
        });
    }
};
