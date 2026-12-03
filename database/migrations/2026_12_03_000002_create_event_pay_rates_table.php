<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateEventPayRatesTable extends Migration
{
    public function up()
    {
        Schema::create('event_pay_rates', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->enum('region_type', ['NCR', 'Provincial'])->unique();
            $table->decimal('event_pay_rate', 12, 2)->default(0);
            $table->decimal('event_billing_rate', 12, 2)->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('event_pay_rates')->insert([
            ['region_type' => 'NCR', 'event_pay_rate' => 0, 'event_billing_rate' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['region_type' => 'Provincial', 'event_pay_rate' => 0, 'event_billing_rate' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('event_pay_rates');
    }
}
