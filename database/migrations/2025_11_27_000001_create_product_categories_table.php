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
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('category_key', 50)->unique()->comment('品类唯一标识符');
            $table->string('category_name', 100)->comment('品类显示名称');
            $table->string('sku_pattern', 100)->comment('SKU匹配模式');
            $table->integer('sort_order')->default(0)->comment('排序权重，数字越小越靠前');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->text('description')->nullable()->comment('品类描述');
            $table->json('metadata')->nullable()->comment('扩展元数据（JSON格式）');
            $table->timestamps();
            
            // 索引
            $table->index(['is_active', 'sort_order'], 'idx_active_sort');
            $table->index('category_key', 'idx_category_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_categories');
    }
};
