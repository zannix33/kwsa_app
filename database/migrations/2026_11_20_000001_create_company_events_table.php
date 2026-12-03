<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(){ Schema::create('company_events', function(Blueprint $table){
  $table->id(); $table->foreignId('company_id')->constrained()->cascadeOnDelete();
  $table->foreignId('area_id')->constrained()->cascadeOnDelete();
  $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
  $table->string('name'); $table->date('start_date'); $table->date('end_date');
  $table->enum('payment_handling',['regular_payroll','paid_on_day'])->default('regular_payroll');
  $table->text('description')->nullable(); $table->boolean('active')->default(true); $table->timestamps();
  $table->index(['company_id','area_id','start_date','end_date']);
 }); }
 public function down(){ Schema::dropIfExists('company_events'); }
};
