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
        Schema::create('direct_purchase_details', function (Blueprint $table) {
            $table->string('direct_purchase_detail_id')->primary()->unique();
            $table->string('direct_purchase_id');
            $table->string('item_id');
            $table->integer('quantity');
            $table->decimal('item_price', 18, 2);
            $table->decimal('item_total_price', 18,2);
            $table->timestamps();

            $table->foreign('direct_purchase_id')->references('direct_purchase_id')->on('direct_purchases');
            $table->foreign('item_id')->references('item_id')->on('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('direct_purchase_details');
    }
};
