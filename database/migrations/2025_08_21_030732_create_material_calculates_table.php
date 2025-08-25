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
        Schema::create('material_calculates', function (Blueprint $table) {
            $table->string('material_calculate_id')->primary()->unique();
            $table->string('material_name');
            $table->string('uom_id');
            $table->timestamps();

            $table->foreign('uom_id')->references('uom_id')->on('uom_s');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_calculates');
    }
};
