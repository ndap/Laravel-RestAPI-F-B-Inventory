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
        Schema::create('direct_purchases', function (Blueprint $table) {
            $table->string('direct_purchase_id')->unique()->primary();
            $table->date('purchase_date');
            $table->string('purchase_store_name');
            $table->string('expense_id');
            $table->decimal('total_dir_purch', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'reject', 'approved_am', 'approved_scm', 'approved_acc', 'approved'])->default('pending');
            $table->string('store_id');
            $table->string('created_by_id');
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();
            $table->string('approved_am_by_id')->nullable();
            $table->timestamp('approved_am_at')->nullable();
            $table->string('approved_scm_by_id')->nullable();
            $table->timestamp('approved_scm_at')->nullable();
            $table->string('approved_acc_by_id')->nullable();
            $table->timestamp('approved_acc_at')->nullable();
            $table->string('rejected_by_id')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->boolean('isInterface')->default(false);

            $table->foreign('expense_id')->references('expense_id')->on('expenses');
            $table->foreign('store_id')->references('store_location_id')->on('store_location');
            $table->foreign('created_by_id')->references('employee_id')->on('users');
            $table->foreign('approved_am_by_id')->references('employee_id')->on('users');
            $table->foreign('approved_scm_by_id')->references('employee_id')->on('users');
            $table->foreign('approved_acc_by_id')->references('employee_id')->on('users');
            $table->foreign('rejected_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('direct_purchases');
    }
};
