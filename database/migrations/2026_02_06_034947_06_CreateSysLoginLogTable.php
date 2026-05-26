<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_login_log', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->unsigned()->nullable();
            $table->string('username', 100);
            $table->string('ip_address', 50);
            $table->string('location', 100)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->dateTime('login_time', 3);
            $table->tinyInteger('status')->default(1);
            $table->string('msg', 200)->nullable();
            $table->string('session_id', 100)->nullable();
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_login_log');
    }
};
