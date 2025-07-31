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
        Schema::create('store_location', function (Blueprint $table) {
            $table->id()->primary();
            $table->unsignedBigInteger('area_id');
            $table->string('store_name');
            $table->string('store_address');
            $table->timestamps();

            $table->foreign('area_id')->references('id')->on('area');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_location');
    }
};
