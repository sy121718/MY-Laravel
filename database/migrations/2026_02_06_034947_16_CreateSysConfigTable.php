<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_config', function (Blueprint $table) {
            $table->id();
            $table->string('group_key', 50);
            $table->string('group_name', 100);
            $table->json('config_data');
            $table->string('remark', 500)->nullable();
            $table->tinyInteger('status')->nullable()->default(1);
            $table->bigInteger('create_by')->unsigned()->nullable();
            $table->dateTime('create_time', 3)->nullable();
            $table->bigInteger('update_by')->unsigned()->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->unique('group_key', 'uk_group_key');
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_config');
    }
};
