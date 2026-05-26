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
        Schema::create('email_send_record', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id')->nullable()->comment('模板ID');
            $table->string('subject', 200)->comment('邮件主题');
            $table->text('content')->comment('邮件内容');
            $table->enum('status', ['pending', 'sending', 'success', 'failed'])->default('pending')->comment('发送状态');
            $table->unsignedInteger('total_recipients')->default(0)->comment('总收件人数');
            $table->unsignedInteger('success_count')->default(0)->comment('成功数');
            $table->unsignedInteger('failed_count')->default(0)->comment('失败数');
            $table->text('error_message')->nullable()->comment('错误信息');
            $table->timestamp('sent_at')->nullable()->comment('发送时间');
            $table->unsignedBigInteger('create_by')->nullable()->comment('创建人ID');
            $table->timestamps();

            $table->index('template_id');
            $table->index('status');
            $table->index('sent_at');
            $table->foreign('template_id')->references('id')->on('email_template')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_send_record');
    }
};
