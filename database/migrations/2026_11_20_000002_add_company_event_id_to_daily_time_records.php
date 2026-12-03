<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(){ if(!Schema::hasColumn('daily_time_records','company_event_id')) Schema::table('daily_time_records',function(Blueprint $table){ $table->foreignId('company_event_id')->nullable()->after('company_id')->constrained('company_events')->nullOnDelete(); }); }
 public function down(){ if(Schema::hasColumn('daily_time_records','company_event_id')) Schema::table('daily_time_records',function(Blueprint $table){ $table->dropForeign(['company_event_id']); $table->dropColumn('company_event_id'); }); }
};
