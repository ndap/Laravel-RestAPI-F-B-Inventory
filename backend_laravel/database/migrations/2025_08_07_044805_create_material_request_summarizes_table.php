<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('material_request_summarizes', function (Blueprint $table) {
            $table->string('material_request_sum_id')->primary()->unique();
            $table->string('status');
            $table->string('approved_proc_by_id')->nullable();
            $table->timestamp('approved_proc_at')->nullable();
            $table->string('rejected_proc_by_id')->nullable();
            $table->timestamp('rejected_proc_at')->nullable();
            $table->text('rejected_remarks')->nullable();
            $table->string('created_by_id');
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();

            $table->foreign('approved_proc_by_id')->references('employee_id')->on('users');
            $table->foreign('rejected_proc_by_id')->references('employee_id')->on('users');
            $table->foreign('created_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_request_summarizes');
    }
};
