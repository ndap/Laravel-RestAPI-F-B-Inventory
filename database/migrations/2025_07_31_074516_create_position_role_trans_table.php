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
        Schema::create('position_role_trans', function (Blueprint $table) {
            $table->string('pr_trans_id')->primary()->unique();
            $table->string('position_id');
            $table->string('role_id');
            $table->boolean('is_allowed')->default(false);
            $table->foreign('position_id')->references('position_id')->on('positions');
            $table->foreign('role_id')->references('role_id')->on('roles');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('position_role_trans');
    }
};
