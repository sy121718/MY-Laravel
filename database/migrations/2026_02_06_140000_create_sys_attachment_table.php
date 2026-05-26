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
        Schema::create('sys_attachment', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable()->comment('分类ID');
            $table->string('file_name', 255)->comment('文件名');
            $table->string('file_path', 500)->nullable()->comment('文件路径');
            $table->unsignedBigInteger('file_size')->default(0)->comment('文件大小(字节)');
            $table->string('file_type', 50)->nullable()->comment('文件类型: image, video, document等');
            $table->string('mime_type', 100)->nullable()->comment('MIME类型');
            $table->string('extension', 20)->nullable()->comment('文件扩展名');
            $table->string('storage_type', 20)->default('local')->comment('存储类型: local, oss, cos等');
            $table->string('storage_path', 500)->nullable()->comment('存储路径');
            $table->string('url', 500)->nullable()->comment('访问URL');
            $table->string('md5', 32)->nullable()->comment('文件MD5');
            $table->json('extra_info')->nullable()->comment('额外信息(JSON)');
            $table->unsignedInteger('download_count')->default(0)->comment('下载次数');
            $table->tinyInteger('status')->default(1)->comment('状态: 0=禁用, 1=启用');
            $table->unsignedBigInteger('create_by')->nullable()->comment('创建人');
            $table->unsignedBigInteger('update_by')->nullable()->comment('更新人');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('category_id');
            $table->index('file_type');
            $table->index('storage_type');
            $table->index('status');
            $table->index('create_by');
            $table->foreign('category_id')->references('id')->on('sys_file_category')->onDelete('set null');
            $table->foreign('create_by')->references('id')->on('sys_admin')->onDelete('set null');
            $table->foreign('update_by')->references('id')->on('sys_admin')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sys_attachment');
    }
};
