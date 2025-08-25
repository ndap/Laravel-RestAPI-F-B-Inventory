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
        Schema::create('material_requests', function (Blueprint $table) {
            $table->string('material_request_id')->primary()->unique();
            $table->date('requested_date');
            $table->date('due_date');
            $table->text('reason')->nullable();
            $table->string('status');
            $table->string('created_by_id');
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();
            $table->string('approved_am_by_id')->nullable();
            $table->timestamp('approved_am_at')->nullable();
            $table->string('rejected_by_id')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->boolean('isSubmission')->default(false);

            $table->foreign('created_by_id')->references('employee_id')->on('users');
            $table->foreign('approved_am_by_id')->references('employee_id')->on('users');
            $table->foreign('rejected_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_requests');
    }
};
