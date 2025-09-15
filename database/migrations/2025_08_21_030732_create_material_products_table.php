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
        Schema::create('material_products', function (Blueprint $table) {
            $table->string('material_product_id')->primary()->unique();
            $table->string('material_name');
            $table->integer('quantity');
            $table->string('uom_id');
            $table->string('created_by_id');
            $table->string('updated_by_id')->nullable();
            $table->timestamps();

            $table->foreign('uom_id')->references('uom_id')->on('uom_s');
            $table->foreign('created_by_id')->references('employee_id')->on('users');
            $table->foreign('updated_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_products');
    }
};
