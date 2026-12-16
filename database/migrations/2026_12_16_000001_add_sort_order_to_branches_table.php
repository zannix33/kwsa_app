<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSortOrderToBranchesTable extends Migration
{
    public function up()
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('company_id');
        });

        // Give existing branches a stable initial order within each area/company group.
        $groups = DB::table('branches')->whereNull('deleted_at')->orderBy('area_id')->orderBy('company_id')->orderBy('id')->get()->groupBy(function ($branch) {
            return ($branch->area_id ?? 'null').'|'.($branch->company_id ?? 'null');
        });
        foreach ($groups as $branches) {
            foreach ($branches->values() as $index => $branch) {
                DB::table('branches')->where('id', $branch->id)->update(['sort_order' => $index + 1]);
            }
        }
    }

    public function down()
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
}
