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
        // 创建数据字典主表
        Schema::create('sys_dict', function (Blueprint $table) {
            $table->id();
            $table->string('dict_name', 100)->comment('字典名称（表名或分类标识）');
            $table->string('dict_code', 50)->comment('字典编码（字段名或通用编码）');
            $table->tinyInteger('status')->default(1)->comment('状态: 0=禁用, 1=启用');
            $table->unsignedBigInteger('create_by')->nullable()->comment('创建人ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('更新人ID');
            $table->dateTime('create_time', 3)->nullable()->comment('创建时间');
            $table->dateTime('update_time', 3)->nullable()->comment('更新时间');

            // 联合唯一约束：同一分类下，编码唯一
            $table->unique(['dict_name', 'dict_code'], 'uk_dict_name_code');
            $table->index('status');
        });

        // 创建字典项表
        Schema::create('sys_dict_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dict_id')->comment('字典ID');
            $table->string('item_label', 100)->comment('项标签');
            $table->string('item_value', 200)->comment('项值');
            $table->integer('sort_order')->default(0)->comment('排序');
            $table->tinyInteger('status')->default(1)->comment('状态: 0=禁用, 1=启用');
            $table->unsignedBigInteger('create_by')->nullable()->comment('创建人ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('更新人ID');
            $table->dateTime('create_time', 3)->nullable()->comment('创建时间');
            $table->dateTime('update_time', 3)->nullable()->comment('更新时间');

            $table->index('dict_id');
            $table->index('status');
            $table->foreign('dict_id')->references('id')->on('sys_dict')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sys_dict_item');
        Schema::dropIfExists('sys_dict');
    }
};
