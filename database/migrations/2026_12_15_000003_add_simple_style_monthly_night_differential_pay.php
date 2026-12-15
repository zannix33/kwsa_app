<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'ncr_night_differential_monthly')) {
                $table->decimal('ncr_night_differential_monthly', 12, 2)->default(0)->after('ncr_uniform_allowance');
            }
            if (!Schema::hasColumn('clients', 'provincial_night_differential_monthly')) {
                $table->decimal('provincial_night_differential_monthly', 12, 2)->default(0)->after('provincial_uniform_allowance');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('clients', 'ncr_night_differential_monthly')) $columns[] = 'ncr_night_differential_monthly';
            if (Schema::hasColumn('clients', 'provincial_night_differential_monthly')) $columns[] = 'provincial_night_differential_monthly';
            if ($columns) $table->dropColumn($columns);
        });
    }
};
