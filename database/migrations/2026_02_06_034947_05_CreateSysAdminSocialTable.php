<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_admin_social', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('admin_id')->nullable();
            $table->string('provider_code', 20)->nullable();
            $table->string('open_id', 100)->nullable();
            $table->string('union_id', 100)->nullable();
            $table->string('access_token', 255)->nullable();
            $table->integer('expires_in')->nullable();
            $table->string('refresh_token', 255)->nullable();
            $table->dateTime('bind_time', 3)->nullable();
            $table->dateTime('last_login_time', 3)->nullable();
            $table->tinyInteger('status')->nullable()->default(1);
            $table->index('admin_id', 'idx_admin_id');
            $table->index('provider_code', 'idx_provider_code');
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_admin_social');
    }
};
