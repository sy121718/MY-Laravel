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
        // sys_cron_job 表添加 create_by 和 update_by
        Schema::table('sys_cron_job', function (Blueprint $table) {
            $table->unsignedBigInteger('create_by')->nullable()->after('update_time')->comment('创建人ID');
            $table->unsignedBigInteger('update_by')->nullable()->after('create_by')->comment('更新人ID');

            $table->index('create_by');
            $table->index('update_by');
            $table->foreign('create_by')->references('id')->on('sys_admin')->onDelete('set null');
            $table->foreign('update_by')->references('id')->on('sys_admin')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sys_cron_job', function (Blueprint $table) {
            $table->dropForeign(['create_by']);
            $table->dropForeign(['update_by']);
            $table->dropIndex(['create_by']);
            $table->dropIndex(['update_by']);
            $table->dropColumn(['create_by', 'update_by']);
        });
    }
};
