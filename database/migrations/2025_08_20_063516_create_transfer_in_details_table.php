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
        Schema::create('transfer_in_details', function (Blueprint $table) {
            $table->string('transfer_in_detail_id')->primary()->unique();
            $table->string('transfer_in_id');
            $table->string('item_id');
            $table->integer('transfer_qty');
            $table->integer('received_qty');

            $table->foreign('transfer_in_id')->references('transfer_in_id')->on('transfer_ins');
            $table->foreign('item_id')->references('item_id')->on('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfer_in_details');
    }
};
