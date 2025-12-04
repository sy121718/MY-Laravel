# WooCommerce 数据同步开发规范

## 📋 概述

基于客户同步功能的成功实践，制定本规范用于指导后续订单、产品等其他模块的同步开发。

## 🏗️ 整体架构

### 目录结构
```
app/Services/Woocommerce/{Module}/
├── {Module}Service.php          # 主服务类
├── {SubModule}Service.php       # 子服务类
└── ...

app/Models/Woocommerce/{Module}/
├── {Module}Model.php            # 主模型
├── {SubModule}Model.php         # 子模型
└── ...
```

## 🎯 主服务类规范

### 1. 基础结构

```php
<?php

namespace App\Services\Woocommerce\{Module};

use App\Models\Woocommerce\{Module}\{Module}Model;
use App\Services\Woocommerce\Site\SiteService;
use App\Services\Woocommerce\WooApiService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * WooCommerce{模块}服务类
 * 基于最佳实践文档的标准化实现
 */
class {Module}Service
{
    public function __construct(
        protected {SubModule}Service ${subModule}Service,
        // ... 其他子服务依赖注入
        protected SiteService $siteService,
        protected WooApiService $wooApiService
    ) {}
}
```

### 2. 核心方法

#### 2.1 数据获取方法
```php
/**
 * 获取{模块}数据并同步
 * 
 * @param int $siteId 站点ID
 * @param array $params 查询参数
 * @return Collection
 */
public function get{Module}s(int $siteId, array $params = []): Collection
{
    // 1. 从数据库返回已同步数据
    return {Module}Model::with(['relations'])->where('site_id', $siteId)->get();
    
    // 2. API同步逻辑（注释掉的实际同步代码）
    try {
        $params = ['_fields' => self::getFields()];
        ${module}Data = $this->wooApiService->get('{modules}', $siteId, $params);
        
        Log::info('获取{模块}数据', ['site_id' => $siteId, 'count' => count(${module}Data)]);
        
        $this->build{Module}Data(${module}Data, $siteId);
        
        return collect(${module}Data);
    } catch (\Exception $e) {
        Log::error('获取{模块}数据失败', ['error' => $e->getMessage()]);
        throw $e;
    }
}
```

#### 2.2 字段定义方法
```php
/**
 * 获取需要从API获取的字段列表
 * 
 * @return string
 */
protected static function getFields(): string
{
    return implode(',', [
        // 核心必需字段
        'id', 'date_created', 'date_modified',
        
        // 业务字段
        'field1', 'field2', 'field3',
        
        // 关联数据
        'meta_data', 'sub_data',
    ]);
}
```

#### 2.3 批量数据处理方法
```php
/**
 * 构建并批量处理{模块}数据
 * 
 * @param array ${module}Data API返回的数据
 * @param int $siteId 站点ID
 */
protected function build{Module}Data(array ${module}Data, int $siteId): void
{
    if (empty(${module}Data)) {
        return;
    }
    
    $startTime = microtime(true);
    Log::info('开始同步{模块}数据', ['site_id' => $siteId, 'count' => count(${module}Data)]);
    
    // 批量数据收集数组
    $all{Module}MainData = [];
    $all{SubModule}Data = [];
    // ... 其他批量数组
    
    // 遍历数据，收集批量处理数组
    foreach (${module}Data as ${module}) {
        ${module}Id = ${module}['id'];
        
        // 1. 处理主体数据
        ${module}MainData = ${module};
        ${module}MainData['site_id'] = $siteId;
        
        // 2. 处理元数据映射
        $this->processAllMetaData(
            ${module}MainData,
            $all{SubModule}Data,
            ${module}Id,
            ${module}['meta_data'] ?? []
        );
        
        // 3. 处理关联数据
        $this->process{SubModule}Data(${module}, $all{SubModule}Data, ${module}Id);
        
        // 4. 清理不属于主表的字段
        unset(${module}MainData['meta_data'], ${module}MainData['sub_data']);
        
        // 5. 收集到批量数组
        $all{Module}MainData[] = ${module}MainData;
    }
    
    // 批量数据库操作（事务保护）
    DB::transaction(function () use (
        $all{Module}MainData,
        $all{SubModule}Data
    ) {
        // 主表数据批量upsert
        if (!empty($all{Module}MainData)) {
            {Module}Model::upsert($all{Module}MainData, ['id']);
            Log::info('批量{模块}数据 upsert 完成', ['count' => count($all{Module}MainData)]);
        }
        
        // 子服务批量处理
        $this->{subModule}Service->sync{SubModule}($all{SubModule}Data);
    });
    
    $executionTime = (microtime(true) - $startTime) * 1000;
    Log::info('{模块}数据同步完成', [
        'site_id' => $siteId,
        'total_count' => count(${module}Data),
        'execution_time_ms' => $executionTime
    ]);
}
```

#### 2.4 元数据处理方法
```php
/**
 * 统一处理所有元数据到各个数据数组
 * 
 * @param array &${module}MainData 主数据引用
 * @param array &$all{SubModule}Data 子数据数组引用
 * @param int ${module}Id 主数据ID
 * @param array $metaData 元数据数组
 */
protected function processAllMetaData(
    array &${module}MainData,
    array &$all{SubModule}Data,
    int ${module}Id,
    array $metaData
): void {
    // 设置默认值
    ${module}MainData['field1'] = null;
    ${module}MainData['field2'] = '';
    
    // 一次遍历处理所有元数据
    foreach ($metaData as $meta) {
        $key = $meta['key'] ?? '';
        $value = $meta['value'] ?? '';
        
        // 处理主表字段
        switch ($key) {
            case 'meta_key1':
                ${module}MainData['field1'] = $value;
                break;
            case 'meta_key2':
                ${module}MainData['field2'] = $value;
                break;
        }
        
        // 处理子表数据
        if (strpos($key, 'sub_prefix_') !== false) {
            $all{SubModule}Data[] = [
                '{module}_id' => ${module}Id,
                'field' => $value,
            ];
        }
    }
}
```

## 🧩 子服务类规范

### 基础结构
```php
<?php

namespace App\Services\Woocommerce\{Module};

use App\Models\Woocommerce\{Module}\{SubModule}Model;
use Illuminate\Support\Facades\Log;

/**
 * {子模块}服务类
 */
class {SubModule}Service
{
    /**
     * 批量同步{子模块}数据
     * 
     * @param array $all{SubModule}Data 所有{子模块}数据
     */
    public function sync{SubModule}(array $all{SubModule}Data)
    {
        if (empty($all{SubModule}Data)) {
            return;
        }
        
        Log::info('开始批量同步{子模块}数据', [
            'count' => count($all{SubModule}Data)
        ]);
        
        // 批量upsert数据
        {SubModule}Model::upsert($all{SubModule}Data, ['{module}_id']);
        
        Log::info('{子模块}数据批量 upsert 完成', [
            'processed_count' => count($all{SubModule}Data)
        ]);
    }
}
```

## 🗄️ 模型类规范

### 主模型
```php
<?php

namespace App\Models\Woocommerce\{Module};

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * WooCommerce{模块}模型
 */
class {Module}Model extends BaseModel
{
    protected $table = 'wc_{modules}';
    
    // 使用WooCommerce原始ID作为主键
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'int';
    
    // 禁用Laravel自动时间戳
    public $timestamps = false;
    
    // 禁用BaseModel的自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;
    
    protected $casts = [
        'id' => 'integer',
        'site_id' => 'integer',
        // ... 其他字段类型转换
    ];
    
    // 关联关系
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id');
    }
    
    public function {subModule}(): HasMany
    {
        return $this->hasMany({SubModule}Model::class, '{module}_id');
    }
}
```

### 子模型
```php
<?php

namespace App\Models\Woocommerce\{Module};

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * {子模块}模型
 */
class {SubModule}Model extends Model
{
    protected $table = 'wc_{module}_{sub_modules}';
    
    // 禁用自动时间戳和自动填充
    public $timestamps = false;
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;
    
    protected $casts = [
        '{module}_id' => 'integer',
        // ... 其他字段类型转换
    ];
    
    public function {module}(): BelongsTo
    {
        return $this->belongsTo({Module}Model::class, '{module}_id');
    }
}
```


## ✅ 开发检查清单

### 服务类开发
- [ ] 主服务类继承正确的命名空间
- [ ] 构造函数正确注入所有依赖
- [ ] 实现 `get{Module}s()` 方法
- [ ] 实现 `getFields()` 静态方法
- [ ] 实现 `build{Module}Data()` 批量处理方法
- [ ] 实现 `processAllMetaData()` 元数据处理方法
- [ ] 所有数据库操作使用 `DB::transaction()` 包装
- [ ] 添加详细的日志记录

### 子服务类开发
- [ ] 实现 `sync{SubModule}()` 批量同步方法
- [ ] 使用 `upsert()` 进行批量数据库操作
- [ ] 添加适当的日志记录

### 模型开发
- [ ] 正确设置表名和主键
- [ ] 禁用不需要的自动功能
- [ ] 定义正确的类型转换
- [ ] 建立正确的关联关系

### 数据库设计
- [ ] 主表使用WooCommerce原始ID作为主键
- [ ] 添加必要的索引
- [ ] 子表正确关联主表
- [ ] 添加适当的注释

## 🚀 性能优化要点

1. **批量操作**: 始终使用批量 `upsert()` 而非循环单条操作
2. **事务保护**: 所有相关操作包装在一个事务中
3. **一次遍历**: 元数据处理在一个循环中完成所有映射
4. **内存优化**: 及时 `unset()` 不需要的大数据
5. **日志记录**: 记录关键节点的执行时间和数据量

## 📝 命名约定

- 服务类: `{Module}Service`
- 子服务类: `{SubModule}Service`
- 主模型: `{Module}Model`
- 子模型: `{SubModule}Model`
- 方法名: `get{Module}s()`, `sync{SubModule}()`, `build{Module}Data()`

---

**注意**: 本规范基于客户同步功能的成功实践总结，请严格按照此规范进行订单等其他模块的开发。
