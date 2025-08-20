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
        Schema::create('wastes', function (Blueprint $table) {
            $table->string('waste_id')->primary()->unique();
            $table->date('waste_date');
            $table->string('created_by_id');
            $table->text('remarks');
            $table->string('approved_am_by_id')->nullable();
            $table->string('approved_am_at')->nullable();
            $table->string('approved_acc_by_id')->nullable();
            $table->string('approved_acc_at')->nullable();
            $table->string('rejected_by_id')->nullable();
            $table->string('rejected_at')->nullable();
            $table->string('rejected_reason')->nullable();
            $table->timestamps();

            $table->foreign('created_by_id')->references('employee_id')->on('users');
            $table->foreign('approved_am_by_id')->references('employee_id')->on('users');
            $table->foreign('approved_acc_by_id')->references('employee_id')->on('users');
            $table->foreign('rejected_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wastes');
    }
};
