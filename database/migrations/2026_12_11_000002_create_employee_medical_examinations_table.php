<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeMedicalExaminationsTable extends Migration
{
    public function up()
    {
        Schema::create('employee_medical_examinations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->enum('test_type', ['physical', 'neuro_psychological', 'drug']);
            $table->enum('status', ['completed', 'pending'])->default('completed');
            $table->date('completed_at')->nullable();
            $table->date('next_due_at')->nullable();
            $table->string('provider')->nullable();
            $table->string('document_path')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('entered_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['test_type', 'status', 'next_due_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_medical_examinations');
    }
}
