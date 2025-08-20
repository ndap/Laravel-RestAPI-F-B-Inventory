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
        Schema::create('transfer_outs', function (Blueprint $table) {
            $table->string('transfer_out_id')->primary()->unique();
            $table->date('transfer_date');
            $table->string('store_source_loc_id');
            $table->string('store_dest_loc_id');
            $table->text('notes')->nullable();
            $table->string('created_by_id');
            $table->timestamp('created_at');
            $table->string('approved_am_by_id')->nullable();
            $table->timestamp('approved_am_at')->nullable();
            $table->string('rejected_by_id')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->boolean('isTransfer_in')->default(false);

            $table->foreign('store_source_loc_id')->references('store_location_id')->on('store_location');
            $table->foreign('store_dest_loc_id')->references('store_location_id')->on('store_location');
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
        Schema::dropIfExists('transfer_outs');
    }
};
