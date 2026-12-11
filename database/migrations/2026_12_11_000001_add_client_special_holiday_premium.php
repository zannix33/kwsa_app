<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->boolean('apply_special_holiday_premium')->default(true)->after('apply_night_diff_rate');
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->json('calculation_snapshot')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropColumn('calculation_snapshot');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('apply_special_holiday_premium');
        });
    }
};
