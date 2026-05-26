<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_role_menu', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('role_id')->unsigned();
            $table->bigInteger('menu_id');
            $table->integer('create_by')->nullable();
            $table->dateTime('create_time', 3)->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->integer('update_by')->nullable();
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_role_menu');
    }
};
