<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_menu_permission', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('menu_id')->nullable();
            $table->bigInteger('permission_id')->unsigned()->nullable();
            $table->bigInteger('create_by')->unsigned()->nullable();
            $table->dateTime('create_time', 3)->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->dateTime('update_by')->nullable();
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_menu_permission');
    }
};
