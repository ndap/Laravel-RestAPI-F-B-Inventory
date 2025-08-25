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
            $table->string('material_calculate_id');
            $table->string('raw_material_id');
            $table->integer('quantity');
            $table->string('uom_id');

            $table->foreign('material_calculate_id')->references('material_calculate_id')->on('material_calculates');
            $table->foreign('raw_material_id')->references('raw_material_id')->on('raw_materials');
            $table->foreign('uom_id')->references('uom_id')->on('uom_s');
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
