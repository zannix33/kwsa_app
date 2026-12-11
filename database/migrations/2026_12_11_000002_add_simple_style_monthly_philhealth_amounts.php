<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'ncr_philhealth_monthly')) {
                $table->decimal('ncr_philhealth_monthly', 12, 2)->default(0)->after('ncr_philhealth_rate');
            }
            if (!Schema::hasColumn('clients', 'provincial_philhealth_monthly')) {
                $table->decimal('provincial_philhealth_monthly', 12, 2)->default(0)->after('provincial_philhealth_rate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (Schema::hasColumn('clients', 'ncr_philhealth_monthly')) $table->dropColumn('ncr_philhealth_monthly');
            if (Schema::hasColumn('clients', 'provincial_philhealth_monthly')) $table->dropColumn('provincial_philhealth_monthly');
        });
    }
};
