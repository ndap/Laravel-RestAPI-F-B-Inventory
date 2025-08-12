<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoleRoleActionTable extends Migration
{
    public function up()
    {
        Schema::create('role_role_action', function (Blueprint $table) {
            $table->id();
            $table->string('role_id');
            $table->unsignedBigInteger('role_action_id');
            $table->boolean('is_allowed')->default(false);

            $table->foreign('role_id')->references('role_id')->on('roles')->onDelete('cascade');
            $table->foreign('role_action_id')->references('id')->on('role_actions')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('role_role_action');
    }
}