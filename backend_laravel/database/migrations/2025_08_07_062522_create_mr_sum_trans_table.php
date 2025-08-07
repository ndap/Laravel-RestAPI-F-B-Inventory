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
        Schema::create('mr_sum_trans', function (Blueprint $table) {
            $table->string('mr_sum_trans_id')->primary()->unique();
            $table->string('material_request_id');
            $table->string('material_request_sum_id');
            $table->timestamps();

            $table->foreign('material_request_id')->references('material_request_id')->on('material_requests');
            $table->foreign('material_request_sum_id')->references('material_request_sum_id')->on('material_request_summarizes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mr_sum_trans');
    }
};
