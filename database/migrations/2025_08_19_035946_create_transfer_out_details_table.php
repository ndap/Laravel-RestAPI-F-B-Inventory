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
        Schema::create('transfer_out_details', function (Blueprint $table) {
            $table->string('transfer_out_detail_id')->primary()->unique();
            $table->string('transfer_out_id');
            $table->string('item_id');
            $table->integer('transfer_qty');

            $table->foreign('transfer_out_id')->references('transfer_out_id')->on('transfer_outs');
            $table->foreign('item_id')->references('item_id')->on('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfer_out_details');
    }
};
