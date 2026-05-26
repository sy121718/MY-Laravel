<?php

namespace App\Models;

use App\common\Utils\Dict\DictFieldResolver;
use App\common\Utils\Model\TreeBuilder;
use App\common\Utils\Model\QueryBuilder\WhereConditionParser;
use App\common\Utils\Model\QueryBuilder\OrderConditionParser;
use App\common\Utils\Timestamp\TimestampHandler;
use App\common\Utils\Validation\FieldUniquenessChecker;
use App\common\Utils\Model\FieldMapTrait;
use Awobaz\Compoships\Compoships;
use Illuminate\Database\Eloquent\Model;

// use GeneaLabs\LaravelModelCaching\Traits\Cachable; // 已禁用缓存

/**
 * Laravel BaseModel 基类
 * 集成功能：时间戳转换、条件查询、排序、搜索、字段映射
 */
abstract class BaseModel extends Model
{
    // use Cachable;
    use Compoships, FieldMapTrait;

    // -------------------------- Laravel 配置 --------------------------

    /** @var bool 使用时间戳 */
    public $timestamps = true;
    /** @var string 自定义创建时间字段名 */
    const CREATED_AT = 'create_time';
    /** @var string 自定义更新时间字段名 */
    const UPDATED_AT = 'update_time';

    /** @var bool 是否自动填充 create_by/update_by */
    protected $autoFillCreate = true;
    protected $autoFillUpdate = true;

    // -------------------------- 自动查询配置 --------------------------

    /**
     * 可筛选字段白名单（支持多种操作符）
     * @var array<string, string|array>
     *
     * 简写格式：'status' => 等价于 ['field' => 'status', 'operator' => '=']
     * 完整格式：'create_time_min' => ['field' => 'create_time', 'operator' => '>=']
     *
     * 支持的操作符：=, !=, >, >=, <, <=
     */
    protected array $whereableFields = [];

    /**
     * 可搜索字段白名单（模糊搜索 OR 逻辑）
     * @var array<string>
     *
     * 示例：['name', 'email', 'phone']
     */
    protected array $searchableFields = [];

    /**
     * 可排序字段白名单
     * @var array<string>
     *
     * 示例：['id', 'create_time', 'sort_order']
     */
    protected array $orderableFields = [];

    /**
     * 模型启动事件
     * 自动注册 create_by/update_by 填充逻辑
     */
    protected static function boot(): void
    {
        parent::boot();

        // 自动填充 create_by 和 update_by
        static::creating(function ($model) {
            TimestampHandler::handleCreating($model);
        });

        static::updating(function ($model) {
            TimestampHandler::handleUpdating($model);
        });
    }

    /**
     * 获取是否自动填充创建人信息
     */
    public function getAutoFillCreate(): bool
    {
        return $this->autoFillCreate ?? true;
    }

    /**
     * 获取是否自动填充更新人信息
     */
    public function getAutoFillUpdate(): bool
    {
        return $this->autoFillUpdate ?? true;
    }

    // -------------------------- 通用校验方法 --------------------------

    /**
     * 检查字段唯一性
     * @param array $conditions 条件数组 ['field' => 'value', ...] 或 ['field' => 'value'] 单字段
     * @param int|null $excludeId 排除的记录ID（用于更新时校验）
     * @return bool true=所有字段都唯一，false=存在重复
     */
    public function isFieldUnique(array $conditions, int $excludeId = null): bool
    {
        return FieldUniquenessChecker::isUnique($this, $conditions, $excludeId);
    }

    // -------------------------- 自动查询作用域 --------------------------

    /**
     * 应用筛选条件（等值/范围查询 -> AND 逻辑）
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param array $data 前端传参
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFilter($query, array $data)
    {
        // 如果模型没有配置白名单，直接返回
        if (empty($this->whereableFields)) {
            return $query;
        }

        $conditions = WhereConditionParser::parse($data, $this->whereableFields);

        foreach ($conditions as [$field, $operator, $value]) {
            $query->where($field, $operator, $value);
        }

        return $query;
    }

    /**
     * 获取可搜索字段白名单（用于 whereAny）
     *
     * 用法：Model::whereAny($model->getSearchableFields(), 'like', "%{$keyword}%")
     * 或：$model->getSearchableFields()
     *
     * @return array 可搜索字段数组
     */
    public function getSearchableFields(): array
    {
        return $this->searchableFields ?? [];
    }

    /**
     * 动态排序（使用 OrderConditionParser 解析）
     *
     * 用法：Model::sort($data) 或 $model->sort(['sort' => ['field' => 'create_time', 'direction' => 'desc']])
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param array $data 排序数据
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSort($query, array $data)
    {
        // 如果模型没有配置白名单，直接返回
        if (empty($this->orderableFields)) {
            return $query;
        }

        $order = OrderConditionParser::parse($data, $this->orderableFields);

        if (!empty($order)) {
            $query->orderBy($order['field'], $order['direction']);
        }

        return $query;
    }

    // -------------------------- 树形结构通用方法 --------------------------

    /**
     * 递归构建树形结构
     * @param array $items 所有记录数组
     * @param int|null $parentId 父节点ID，null=自动识别根节点
     * @param string $parentColumn 父ID字段名，默认 'parent_id'
     * @return array 树形结构数组

     */
    public function buildTree(array $items, ?int $parentId = null, string $parentColumn = 'parent_id'): array
    {
        return TreeBuilder::build($items, $parentId, $parentColumn);
    }

    // -------------------------- 字典映射入口 --------------------------

    /**
     * 动态获取字典文本字段
     * 处理直接属性访问：$model->status_text
     *
     * @param string $key 属性名
     * @return mixed
     */
    public function __get($key)
    {
        $parsed = DictFieldResolver::parseAttributeKey($key);
        if ($parsed['isDictField']) {
            return $this->getFieldLabel($parsed['field']);
        }

        return parent::__get($key);
    }

    /**
     * 动态处理字典访问器调用
     * Laravel 调用 getXxxTextAttribute() 时自动查找字典
     *
     * @param string $method 方法名
     * @param array $parameters 参数
     * @return mixed
     */
    public function __call($method, $parameters)
    {
        $parsed = DictFieldResolver::parseAccessorMethod($method);
        if ($parsed['isAccessor']) {
            return $this->getFieldLabel($parsed['field']);
        }

        return parent::__call($method, $parameters);
    }

    /**
     * 获取字段对应的字典标签
     * 自动根据 表名 + 字段名 查找字典配置
     *
     * @param string $field 字段名
     * @param string|null $default 默认值
     * @return string|null
     */
    public function getFieldLabel(string $field, ?string $default = null): ?string
    {
        $value = $this->getAttribute($field);

        if ($value === null) {
            return $default;
        }

        // 委托给 DictFieldResolver 处理
        return DictFieldResolver::getLabel(
            $this->getTable(),
            $field,
            $value,
            $default ?? (string)$value
        );
    }


}
