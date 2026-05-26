<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_admin_role', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('admin_id')->unsigned();
            $table->bigInteger('role_id')->unsigned();
            $table->bigInteger('create_by')->unsigned()->nullable();
            $table->dateTime('create_time', 3)->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->bigInteger('update_by')->nullable();
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_admin_role');
    }
};
