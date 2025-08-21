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
        Schema::create('waste_reasons', function (Blueprint $table) {
            $table->string('waste_reason_id')->primary()->unique();
            $table->string('waste_name');
            $table->string('created_by_id');
            $table->string('created_at');
            $table->string('updated_by_id')->nullable();
            $table->string('updated_at')->nullable();
            $table->boolean('isActive')->default(true);

            $table->foreign('created_by_id')->references('employee_id')->on('users');
            $table->foreign('updated_by_id')->references('employee_id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waste_reasons');
    }
};
