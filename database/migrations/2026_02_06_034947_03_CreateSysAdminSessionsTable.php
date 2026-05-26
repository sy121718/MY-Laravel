<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_admin_sessions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('admin_id')->unsigned();
            $table->string('device_type', 20);
            $table->string('device_info', 200)->nullable();
            $table->text('jwt_token');
            $table->string('login_ip', 50);
            $table->dateTime('login_time', 3);
            $table->dateTime('last_active_time', 3);
            $table->dateTime('expires_at', 3);
            $table->tinyInteger('status')->default(1);
            $table->dateTime('create_time', 3);
            $table->dateTime('update_time', 3)->nullable();
            $table->string('create_by', 255)->nullable();
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_admin_sessions');
    }
};
