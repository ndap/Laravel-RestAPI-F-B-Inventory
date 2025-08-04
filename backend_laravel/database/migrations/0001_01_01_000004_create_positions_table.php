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
        Schema::create('positions', function (Blueprint $table) {
            $table->string('position_id')->primary()->unique();
            $table->string('position_name');
            $table->boolean('isActive');
            $table->unsignedBigInteger('created_by_user');
            $table->timestamp('created_at');
            $table->unsignedBigInteger('updated_by_user')->nullable();
            $table->timestamp('updated_at')->nullable();

            // $table->foreign('created_by_user')->references('id')->on('users');
            // $table->foreign('updated_by_user')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};
