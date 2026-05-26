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
        Schema::create('email_send_recipient', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('record_id')->comment('发送记录ID');
            $table->string('email', 100)->comment('收件人邮箱');
            $table->string('name', 100)->nullable()->comment('收件人姓名');
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending')->comment('发送状态');
            $table->text('error_message')->nullable()->comment('错误信息');
            $table->timestamp('sent_at')->nullable()->comment('发送时间');
            $table->timestamps();

            $table->index('record_id');
            $table->index('email');
            $table->index('status');
            $table->foreign('record_id')->references('id')->on('email_send_record')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_send_recipient');
    }
};
