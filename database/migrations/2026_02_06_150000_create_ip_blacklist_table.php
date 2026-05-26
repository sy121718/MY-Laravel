<?php

declare(strict_types=1);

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
        Schema::create('ip_blacklist', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address', 45)->comment('IP地址（支持IPv4和IPv6）');
            $table->string('error_type', 50)->default('other')->comment('错误类型：login_failure,api_abuse,sql_injection,xss_attack,other');
            $table->string('ban_reason', 500)->nullable()->comment('拉黑原因');
            $table->integer('ban_duration')->default(30)->comment('拉黑时长（分钟）');
            $table->timestamp('banned_at')->useCurrent()->comment('拉黑时间');
            $table->timestamp('banned_until')->nullable()->comment('拉黑到期时间');
            $table->unsignedInteger('ban_count')->default(1)->comment('拉黑次数（累计）');
            $table->unsignedInteger('operator_id')->nullable()->comment('操作人ID');
            $table->tinyInteger('status')->default(1)->comment('状态：0-已失效，1-生效中，2-手动解除');
            $table->string('remark')->nullable()->comment('备注');
            $table->timestamps();

            // 索引
            $table->unique(['ip_address', 'banned_at'], 'unique_ip_banned');
            $table->index('ip_address', 'idx_ip_address');
            $table->index('banned_until', 'idx_banned_until');
            $table->index('status', 'idx_status');
            $table->index('error_type', 'idx_error_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ip_blacklist');
    }
};
