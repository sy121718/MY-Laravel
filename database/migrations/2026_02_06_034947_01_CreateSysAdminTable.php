<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_admin', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50);
            $table->string('password', 100);
            $table->string('name', 50)->nullable();
            $table->string('avatar', 255)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('is_admin')->default(0);
            $table->smallInteger('login_failure_count')->unsigned()->default(0);
            $table->dateTime('locked_until', 3)->nullable();
            $table->dateTime('last_failure_time', 3)->nullable();
            $table->string('register_ip', 50)->nullable();
            $table->string('register_location', 100)->nullable();
            $table->string('last_login_ip', 50)->nullable();
            $table->string('last_login_location', 100)->nullable();
            $table->string('last_login_isp', 50)->nullable();
            $table->dateTime('last_login_time', 3)->nullable();
            $table->bigInteger('create_by')->unsigned();
            $table->dateTime('create_time', 3)->nullable();
            $table->bigInteger('update_by')->unsigned();
            $table->dateTime('update_time', 3)->nullable();
            $table->dateTime('deleted_at', 3)->nullable();
            $table->unique('username', 'uk_username');
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_admin');
    }
};
