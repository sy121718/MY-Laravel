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
        Schema::create('sys_file_category', function (Blueprint $table) {
            $table->id();
            $table->string('category_name', 100)->comment('分类名称');
            $table->string('category_code', 50)->unique()->comment('分类编码');
            $table->unsignedInteger('parent_id')->default(0)->comment('父级ID');
            $table->unsignedInteger('sort_order')->default(0)->comment('排序');
            $table->string('icon', 50)->nullable()->comment('图标');
            $table->tinyInteger('status')->default(1)->comment('状态');
            $table->unsignedBigInteger('create_by')->nullable()->comment('创建人');
            $table->unsignedBigInteger('update_by')->nullable()->comment('更新人');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('parent_id');
            $table->index('status');
            $table->foreign('create_by')->references('id')->on('sys_admin')->onDelete('set null');
            $table->foreign('update_by')->references('id')->on('sys_admin')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sys_file_category');
    }
};
