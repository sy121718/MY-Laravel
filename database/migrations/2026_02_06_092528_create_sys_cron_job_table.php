<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sys_cron_job', function (Blueprint $table) {
            $table->id();
            $table->string('job_name', 100)->comment('任务名称');
            $table->string('job_category', 50)->nullable()->comment('任务分类');
            $table->text('description')->nullable()->comment('任务描述');
            $table->string('cron_expression', 100)->comment('Cron表达式');
            $table->string('command', 500)->comment('执行命令');
            $table->tinyInteger('status')->default(1)->comment('状态: 0=禁用, 1=启用');
            $table->integer('sort_order')->default(0)->comment('排序');
            $table->timestamp('last_sync_time')->nullable()->comment('最后同步时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status');
            $table->index('job_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sys_cron_job');
    }
};
