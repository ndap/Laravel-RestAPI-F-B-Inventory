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
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->string('stock_opname_id')->primary()->unique();
            $table->date('stock_opname_date');
            $table->date('input_date');
            $table->string('store_location_by_id');
            $table->string('counted_by_id');
            $table->string('prepared_by_id');
            $table->string('status')->default('on going');
            $table->string('created_by_id');
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();

            $table->foreign('store_location_by_id')->references('store_location_id')->on('store_location');
            $table->foreign('counted_by_id')->references('employee_id')->on('users');
            $table->foreign('prepared_by_id')->references('employee_id')->on('users');
            $table->foreign('created_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_opnames');
    }
};
