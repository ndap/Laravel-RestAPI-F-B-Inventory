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
        Schema::create('material_request_details', function (Blueprint $table) {
            $table->string('material_request_detail_id')->primary()->unique();
            $table->string('material_request_id');
            $table->string('item_id');
            $table->integer('quantity');
            $table->timestamps();

            $table->foreign('material_request_id')->references('material_request_id')->on('material_requests');
            $table->foreign('item_id')->references('item_id')->on('items');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_request_details');
    }
};
