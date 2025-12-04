# WooCommerce 数据同步最佳实践

> 基于商品模块的成功经验，总结出的数据同步标准化流程，适用于订单、用户等所有WooCommerce数据模块。

## 📋 目录

- [核心设计原则](#核心设计原则)
- [数据库设计规范](#数据库设计规范)
- [服务层架构](#服务层架构)
- [数据同步策略](#数据同步策略)
- [错误处理与日志](#错误处理与日志)
- [性能优化](#性能优化)
- [实施检查清单](#实施检查清单)

## 🎯 核心设计原则

### 1. **保持原始ID一致性**
```php
// ✅ 正确：使用WooCommerce原始ID
$productData = [
    'id' => $wooProduct['id'],  // 使用原始ID：351800
    'name' => $wooProduct['name'],
    'site_id' => $siteId
];

// ❌ 错误：让数据库自动生成ID
$productData = [
    // 缺少id字段，会导致数据不一致
    'name' => $wooProduct['name'],
];
```

### 2. **关联表的特殊处理**
- **主实体表**：使用原始ID（如商品、分类、用户）
- **关联表**：使用数据库自增ID，但关联字段保持原始ID

```php
// 商品属性表设计
Schema::create('product_attributes', function (Blueprint $table) {
    $table->id();                    // 数据库自增主键
    $table->unsignedBigInteger('product_id');     // 商品原始ID
    $table->integer('attribute_id');              // WooCommerce属性ID（通常为0）
    $table->string('name');
    // ...
});
```

### 3. **删除+插入 vs Upsert**
```php
// ✅ 推荐：删除+插入（适用于关联表）
ProductAttributeModel::where('product_id', $productId)->delete();
ProductAttributeModel::insert($attributeData);

// ✅ 也可以：Upsert（适用于主实体表）
ProductModel::upsert($productData, ['id'], ['name', 'price', 'updated_at']);
```

## 🗄️ 数据库设计规范

### 主实体表结构
```php
Schema::create('products', function (Blueprint $table) {
    $table->unsignedBigInteger('id')->primary();  // 使用WooCommerce原始ID
    $table->unsignedBigInteger('site_id');        // 多站点支持
    $table->string('name');
    $table->string('slug')->nullable();
    $table->decimal('price', 10, 2)->nullable();
    // ... 其他WooCommerce字段
    $table->timestamps();
    
    // 索引
    $table->index(['site_id', 'status']);
    $table->foreign('site_id')->references('id')->on('sites');
});
```

### 关联表结构
```php
Schema::create('product_categories', function (Blueprint $table) {
    $table->id();                                 // 数据库自增主键
    $table->unsignedBigInteger('product_id');     // 商品原始ID
    $table->unsignedBigInteger('category_id');    // 分类原始ID
    $table->timestamps();
    
    // 唯一约束防重复
    $table->unique(['product_id', 'category_id']);
    $table->foreign('product_id')->references('id')->on('products');
});
```

### 站点管理表
```php
Schema::create('sites', function (Blueprint $table) {
    $table->id();
    $table->string('site_name');
    $table->string('site_url');
    $table->string('consumer_key')->nullable();
    $table->string('consumer_secret')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

## 🏗️ 服务层架构

### 目录结构
```
app/Services/Woocommerce/
├── Product/
│   ├── ProductService.php      # 主服务类
│   ├── ImageService.php        # 图片处理
│   ├── CategoriesService.php   # 分类处理
│   ├── AttributesService.php   # 属性处理
│   └── TagService.php          # 标签处理
├── Order/
│   ├── OrderService.php
│   ├── OrderItemService.php
│   └── ShippingService.php
└── User/
    ├── UserService.php
    └── UserMetaService.php
```

### 主服务类模板
```php
<?php

namespace App\Services\Woocommerce\Product;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProductService
{
    protected $imageService;
    protected $categoriesService;
    protected $attributesService;
    protected $tagService;

    public function __construct(
        ImageService $imageService,
        CategoriesService $categoriesService,
        AttributesService $attributesService,
        TagService $tagService
    ) {
        $this->imageService = $imageService;
        $this->categoriesService = $categoriesService;
        $this->attributesService = $attributesService;
        $this->tagService = $tagService;
    }

    /**
     * 同步单个商品数据
     */
    public function syncProduct(array $productData, int $siteId): bool
    {
        try {
            DB::beginTransaction();
            
            Log::info('开始同步商品', [
                'product_id' => $productData['id'],
                'site_id' => $siteId
            ]);

            // 1. 同步主实体数据
            $this->syncMainEntity($productData, $siteId);
            
            // 2. 同步关联数据
            $this->syncRelatedData($productData, $siteId);
            
            DB::commit();
            
            Log::info('商品同步完成', [
                'product_id' => $productData['id']
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('商品同步失败', [
                'product_id' => $productData['id'] ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return false;
        }
    }

    /**
     * 同步主实体数据
     */
    protected function syncMainEntity(array $productData, int $siteId): void
    {
        $mainData = [
            'id' => $productData['id'],
            'site_id' => $siteId,
            'name' => $productData['name'] ?? '',
            'slug' => $productData['slug'] ?? '',
            'price' => $productData['price'] ?? null,
            // ... 映射其他字段
            'updated_at' => now()
        ];

        ProductModel::upsert(
            [$mainData],
            ['id'],  // 唯一键
            array_keys($mainData)  // 更新字段
        );
    }

    /**
     * 同步关联数据
     */
    protected function syncRelatedData(array $productData, int $siteId): void
    {
        $productId = $productData['id'];

        // 图片
        if (!empty($productData['images'])) {
            $this->imageService->syncImages($productData['images'], $productId);
        }

        // 分类
        if (!empty($productData['categories'])) {
            $this->categoriesService->syncCategories($productData['categories'], $productId, $siteId);
        }

        // 属性
        if (!empty($productData['attributes'])) {
            $this->attributesService->syncAttributes($productData['attributes'], $productId);
        }

        // 标签
        if (!empty($productData['tags'])) {
            $this->tagService->syncTags($productData['tags'], $productId, $siteId);
        }
    }
}
```

### 子服务类模板
```php
<?php

namespace App\Services\Woocommerce\Product;

use Illuminate\Support\Facades\Log;

class ImageService
{
    /**
     * 同步图片数据
     */
    public function syncImages(array $images, int $productId): void
    {
        Log::info('开始同步图片数据', [
            'product_id' => $productId,
            'images_count' => count($images)
        ]);

        // 准备数据
        $imageData = [];
        foreach ($images as $index => $image) {
            $imageData[] = [
                'id' => $image['id'],                    // 使用原始ID
                'product_id' => $productId,
                'name' => $image['name'] ?? '',
                'src' => $image['src'] ?? '',
                'alt' => $image['alt'] ?? '',
                'sort_order' => $index,
                'is_main' => $index === 0,
                'date_created' => $this->parseDate($image['date_created'] ?? null),
                'date_modified' => $this->parseDate($image['date_modified'] ?? null),
                'updated_at' => now()
            ];
        }

        // 删除+插入策略
        ProductImageModel::where('product_id', $productId)->delete();
        
        if (!empty($imageData)) {
            ProductImageModel::insert($imageData);
        }

        Log::info('图片数据同步完成', [
            'product_id' => $productId,
            'processed_images' => count($imageData)
        ]);
    }

    /**
     * 解析日期格式
     */
    protected function parseDate(?string $dateString): ?string
    {
        if (empty($dateString)) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($dateString)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            Log::warning('日期解析失败', [
                'date_string' => $dateString,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
}
```

## 🔄 数据同步策略

### 1. **主实体数据：Upsert策略**
```php
// 适用于：商品、订单、用户等主表
ProductModel::upsert(
    $productData,
    ['id'],                    // 唯一键：使用原始ID
    ['name', 'price', 'status', 'updated_at']  // 更新字段
);
```

### 2. **关联数据：删除+插入策略**
```php
// 适用于：图片、分类关联、订单项等关联表
ProductImageModel::where('product_id', $productId)->delete();
ProductImageModel::insert($imageData);
```

### 3. **批量操作优化**
```php
// ✅ 批量插入
ProductModel::insert($batchData);

// ❌ 避免循环插入
foreach ($products as $product) {
    ProductModel::create($product);  // 性能差
}
```

## 📝 错误处理与日志

### 日志记录标准
```php
// 开始操作
Log::info('开始同步数据', [
    'module' => 'product',
    'operation' => 'sync',
    'entity_id' => $productId,
    'site_id' => $siteId,
    'data_count' => count($data)
]);

// 详细步骤
Log::info('执行数据库操作', [
    'table' => 'products',
    'operation' => 'upsert',
    'affected_rows' => $result
]);

// 错误处理
Log::error('数据同步失败', [
    'entity_id' => $productId,
    'error_message' => $e->getMessage(),
    'error_code' => $e->getCode(),
    'trace' => $e->getTraceAsString(),
    'input_data' => $inputData  // 注意：敏感信息需要过滤
]);

// 完成操作
Log::info('数据同步完成', [
    'entity_id' => $productId,
    'execution_time' => microtime(true) - $startTime,
    'memory_usage' => memory_get_usage(true)
]);
```

### 异常处理模式
```php
public function syncData(array $data, int $siteId): bool
{
    try {
        DB::beginTransaction();
        
        // 数据验证
        $this->validateData($data);
        
        // 执行同步
        $this->performSync($data, $siteId);
        
        DB::commit();
        return true;
        
    } catch (ValidationException $e) {
        DB::rollBack();
        Log::warning('数据验证失败', [
            'errors' => $e->errors(),
            'data' => $data
        ]);
        return false;
        
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('同步过程异常', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return false;
    }
}
```

## ⚡ 性能优化

### 1. **批量操作**
```php
// ✅ 批量upsert
ProductModel::upsert($batchData, ['id'], $updateFields);

// ✅ 批量删除
ProductImageModel::whereIn('product_id', $productIds)->delete();
```

### 2. **数据库索引**
```php
// 关键索引
$table->index(['site_id', 'status']);          // 查询优化
$table->index('created_at');                   // 时间范围查询
$table->unique(['product_id', 'category_id']); // 防重复
```

### 3. **内存管理**
```php
// 大数据量处理
$products = collect($largeDataSet)->chunk(100);
foreach ($products as $batch) {
    $this->processBatch($batch->toArray());
    
    // 释放内存
    unset($batch);
    gc_collect_cycles();
}
```

### 4. **查询优化**
```php
// ✅ 预加载关联
$products = ProductModel::with(['images', 'categories', 'attributes'])
    ->where('site_id', $siteId)
    ->get();

// ✅ 选择必要字段
$products = ProductModel::select(['id', 'name', 'price'])
    ->where('site_id', $siteId)
    ->get();
```

## 📋 实施检查清单

### 数据库设计 ✅
- [ ] 主表使用WooCommerce原始ID作为主键
- [ ] 关联表设计合理的唯一约束
- [ ] 添加必要的索引
- [ ] 外键约束设置正确
- [ ] 支持多站点架构

### 服务层架构 ✅
- [ ] 主服务类负责整体流程控制
- [ ] 子服务类处理具体业务逻辑
- [ ] 使用依赖注入管理服务关系
- [ ] 合理的异常处理和事务管理

### 数据同步策略 ✅
- [ ] 主实体使用Upsert策略
- [ ] 关联数据使用删除+插入策略
- [ ] 批量操作优化性能
- [ ] 保持数据一致性

### 日志与监控 ✅
- [ ] 详细的操作日志记录
- [ ] 结构化的错误信息
- [ ] 性能指标监控
- [ ] 异常告警机制

### 测试验证 ✅
- [ ] 单元测试覆盖核心逻辑
- [ ] 集成测试验证完整流程
- [ ] 性能测试确保可扩展性
- [ ] 数据一致性验证

## 🚀 应用到其他模块

### 订单模块示例
```php
// 订单主表
Schema::create('orders', function (Blueprint $table) {
    $table->unsignedBigInteger('id')->primary();  // WooCommerce订单ID
    $table->unsignedBigInteger('site_id');
    $table->string('status');
    $table->decimal('total', 10, 2);
    // ...
});

// 订单项关联表
Schema::create('order_items', function (Blueprint $table) {
    $table->id();                                 // 数据库自增
    $table->unsignedBigInteger('order_id');       // 订单原始ID
    $table->unsignedBigInteger('product_id');     // 商品原始ID
    $table->integer('quantity');
    $table->decimal('price', 10, 2);
    // ...
});
```

### 用户模块示例
```php
// 用户主表
Schema::create('customers', function (Blueprint $table) {
    $table->unsignedBigInteger('id')->primary();  // WooCommerce用户ID
    $table->unsignedBigInteger('site_id');
    $table->string('email');
    $table->string('first_name')->nullable();
    $table->string('last_name')->nullable();
    // ...
});

// 用户元数据
Schema::create('customer_meta', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('customer_id');
    $table->string('meta_key');
    $table->text('meta_value')->nullable();
    // ...
});
```

## 📚 参考资源

- [WooCommerce REST API 文档](https://woocommerce.github.io/woocommerce-rest-api-docs/)
- [Laravel Eloquent 批量操作](https://laravel.com/docs/eloquent#mass-assignment)
- [数据库索引优化指南](https://dev.mysql.com/doc/refman/8.0/en/optimization-indexes.html)

---

**版本**: v1.0  
**最后更新**: 2025-10-11  
**适用范围**: Laravel + WooCommerce REST API 集成项目  
**维护者**: 开发团队
