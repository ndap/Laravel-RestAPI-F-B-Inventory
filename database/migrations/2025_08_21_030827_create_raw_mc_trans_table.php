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
        Schema::create('raw_mc_trans', function (Blueprint $table) {
            $table->string('raw_mc_trans_id')->primary()->unique();
            $table->string('material_product_id');
            $table->string('raw_material_item_id');

            $table->foreign('material_product_id')->references('material_product_id')->on('material_products');
            $table->foreign('raw_material_item_id')->references('raw_material_item_id')->on('raw_material_items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raw_mc_trans');
    }
};
