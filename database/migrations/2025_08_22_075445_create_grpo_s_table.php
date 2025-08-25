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
        Schema::create('grpo_s', function (Blueprint $table) {
            $table->string('grpo_id')->primary()->unique();
            $table->string('purchase_order_id');
            $table->date('receive_date');
            $table->string('expense_type_id');
            $table->string('shipper_user_id');
            $table->string('receiver_user_id');
            $table->string('vendor_code');
            $table->string('vendor_name');
            $table->text('notes')->nullable();
            $table->string('status');
            $table->string('created_by_id');
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();
            $table->string('approved_sc_by_id')->nullable();
            $table->timestamp('approved_sc_at')->nullable();
            $table->string('rejected_sc_by_id')->nullable();
            $table->timestamp('rejected_sc_at')->nullable();
            $table->text('rejected_reason')->nullable();

            $table->foreign('purchase_order_id')->references('purchase_order_id')->on('purchase_orders');
            $table->foreign('expense_type_id')->references('expense_id')->on('expenses');
            $table->foreign('shipper_user_id')->references('employee_id')->on('users');
            $table->foreign('receiver_user_id')->references('employee_id')->on('users');
            $table->foreign('created_by_id')->references('employee_id')->on('users');
            $table->foreign('approved_sc_by_id')->references('employee_id')->on('users');
            $table->foreign('rejected_sc_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grpo_s');
    }
};
