<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_operation_logs', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('admin_id')->unsigned();
            $table->bigInteger('menu_id')->nullable();
            $table->bigInteger('perm_dict_id')->unsigned()->nullable();
            $table->string('service_method', 200)->nullable();
            $table->string('operation', 100);
            $table->string('api_path', 100)->nullable();
            $table->string('http_method', 10)->nullable();
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->string('ip', 50);
            $table->string('location', 100)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->tinyInteger('result')->default(1);
            $table->text('content')->nullable();
            $table->integer('execution_time')->unsigned()->nullable();
            $table->bigInteger('create_by')->unsigned()->nullable();
            $table->dateTime('create_time', 3);
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_operation_logs');
    }
};
