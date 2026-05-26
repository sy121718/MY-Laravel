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
        Schema::create('email_template', function (Blueprint $table) {
            $table->id();
            $table->string('template_name', 100)->comment('模板名称');
            $table->string('template_code', 50)->unique()->comment('模板编码');
            $table->string('subject', 200)->comment('邮件主题');
            $table->text('content')->comment('邮件内容（支持变量）');
            $table->string('template_type', 20)->default('html')->comment('模板类型: html/text');
            $table->json('variables')->nullable()->comment('可用变量列表');
            $table->tinyInteger('status')->default(1)->comment('状态: 0=禁用,1=启用');
            $table->unsignedBigInteger('create_by')->nullable()->comment('创建人ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('更新人ID');
            $table->timestamps();

            $table->index('template_code');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_template');
    }
};
