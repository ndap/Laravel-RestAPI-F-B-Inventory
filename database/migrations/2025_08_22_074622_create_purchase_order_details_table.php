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
        Schema::create('purchase_order_details', function (Blueprint $table) {
            $table->string('purchase_order_detail_id')->primary()->unique();
            $table->string('purchase_order_id');
            $table->string('item_id');
            $table->integer('quantity');
            $table->integer('remaining_qty');
            $table->string('UoM');

            $table->foreign('purchase_order_id')->references('purchase_order_id')->on('purchase_orders');
            $table->foreign('item_id')->references('item_id')->on('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_details');
    }
};
