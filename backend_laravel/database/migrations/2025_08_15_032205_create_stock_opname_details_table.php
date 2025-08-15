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
        Schema::create('stock_opname_details', function (Blueprint $table) {
            $table->string('stock_opname_detail_id')->primary()->unique();
            $table->string('stock_opname_id');
            $table->string('item_id');
            $table->integer('quantity');

            $table->foreign('stock_opname_id')->references('stock_opname_id')->on('stock_opnames');
            $table->foreign('item_id')->references('item_id')->on('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_opname_details');
    }
};
