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
        Schema::table('sys_admin_social', function (Blueprint $table) {
            // 添加 bind_time 字段（如果不存在）
            if (!Schema::hasColumn('sys_admin_social', 'bind_time')) {
                $table->timestamp('bind_time')->nullable()->after('provider_code');
            }
            // 添加 last_login_time 字段（如果不存在）
            if (!Schema::hasColumn('sys_admin_social', 'last_login_time')) {
                $table->timestamp('last_login_time')->nullable()->after('bind_time');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sys_admin_social', function (Blueprint $table) {
            $table->dropColumn(['bind_time', 'last_login_time']);
        });
    }
};
