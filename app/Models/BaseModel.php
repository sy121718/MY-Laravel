<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
// use GeneaLabs\LaravelModelCaching\Traits\Cachable; // 已禁用缓存
use App\Utils\Model\QueryBuilder\WhereConditionParser;
use App\Utils\Model\QueryBuilder\OrderConditionParser;
use App\Utils\Model\QueryBuilder\SearchQueryBuilder;
use App\Utils\Model\Relations\RelationFieldValidator;
use App\Utils\Model\Relations\RelationQueryApplier;
use App\Utils\Timestamp\TimestampHandler;
use App\Utils\Timestamp\TimestampConverter;
use App\Utils\Validation\FieldUniquenessChecker;
use App\Utils\Model\TreeBuilder;
use \Awobaz\Compoships\Compoships;

/**
 * Laravel BaseModel 基类
 * 集成功能：时间戳转换、条件查询、排序、搜索
 */
abstract class BaseModel extends Model
{
    // use Cachable;
    use Compoships;


    // -------------------------- Laravel 配置 --------------------------

    /** @var bool 使用时间戳 */
    public $timestamps = true;

    /** @var string 时间戳存储格式 - 使用Unix时间戳格式 */
    protected $dateFormat = 'U'; // 使用Unix时间戳格式，避免自动转换为datetime

    /** @var string 自定义创建时间字段名 */
    const CREATED_AT = 'create_time';

    /** @var string 自定义更新时间字段名 */
    const UPDATED_AT = 'update_time';

    /** @var array 时间戳字段列表（毫秒时间戳） */
    protected $timestampFields = [
        'create_time', 'update_time', 'last_login_time', 'register_at',
        'last_login_at', 'login_time', 'last_active_time', 'expires_at',
        'start_time', 'end_time', 'publish_time', 'expire_time',
        'send_time', 'operation_time', 'attempt_time', 'reset_time'
    ];

    /** @var array 隐藏字段 */
    protected $hidden = [
        'password', 'secret', 'token', 'private_key', 'access_token',
        'refresh_token', 'api_key', 'salt', 'hash', 'signature'
    ];


    // -------------------------- 自动填充配置 --------------------------

    /** @var bool 是否自动填充创建人和创建时间 */
    protected $autoFillCreate = true;
    /** @var bool 是否自动填充更新人和更新时间 可以在子类重写  protected $autoFillUpdate = false; // 禁用时间戳*/
    protected $autoFillUpdate = true;

    /**
     * @var bool 是否启用自动时间戳（子类可覆盖）
     如需禁用：在子类中设置 protected $enableTimestamps = false;

     */
    protected $enableTimestamps = true;



    // -------------------------- 模型事件 --------------------------

    /**
     * 模型启动方法 - 自动填充创建人和更新人，统一时间戳配置
     */
    protected static function boot()
    {
        parent::boot();


        // 创建前：自动填充时间戳和创建人
        static::creating(function ($model) {
            TimestampHandler::handleCreating($model);
        });

        // 更新前：自动填充时间戳和更新人
        static::updating(function ($model) {
            TimestampHandler::handleUpdating($model);
        });
    }


    // -------------------------- 时间戳转换方法 --------------------------

    /**
     * 重写Laravel时间戳方法，返回毫秒时间戳
     * @return int
     */
    public function freshTimestamp()
    {
        return TimestampHandler::freshTimestamp();
    }

    /**
     * 重写属性转换方法，统一处理所有时间戳相关逻辑
     */
    protected function castAttribute($key, $value)
    {
        $converted = TimestampHandler::castAttribute($key, $value, $this);
        return $converted !== $value ? $converted : parent::castAttribute($key, $value);
    }

    /**
     * 重写 asDateTime 和 serializeDate 方法，确保时间戳处理一致性
     */
    protected function asDateTime($value)
    {
        $converted = TimestampHandler::asDateTime($value);
        return $converted ?? parent::asDateTime($value);
    }

    protected function serializeDate(\DateTimeInterface $date)
    {
        return TimestampHandler::serializeDate($date);
    }




    /**
     * 转换时间戳值（时间字符串 -> 毫秒时间戳）
     * @param string $field 字段名
     * @param mixed $value 字段值
     * @return mixed 转换后的值
     *
     * 示例：'2024-01-01 12:00:00' -> 1704067200000
     */
    protected function convertTimestampValue(string $field, $value)
    {
        return TimestampConverter::convertValue($field, $value, $this);
    }






    // -------------------------- 查询筛选方法 --------------------------
    /**
     * 解析查询条件（支持主表+关联表）
     * @param array $filters 请求参数
     * @param bool $useBuilder 是否返回构建器格式，默认false返回原始数组
     * @return array|\Closure|false 默认返回原始数组，$useBuilder=true时：有条件返回闭包，无条件返回false
     */
    public function parseWhere(array $filters, bool $useBuilder = false)
    {
        //  使用原有工具类解析条件
        $whereConditions = WhereConditionParser::parse(
            $filters,
            $this->getWhereableFields(),
            $this->getOrderableFields(),
            $this
        );
        if (!$useBuilder) {
            return $whereConditions;
        }
        //  构建器模式：检查是否有有效条件
        $hasConditions = !empty($whereConditions);
        //  如果没有条件，返回false（when()会跳过）
        if (!$hasConditions) {
            return false;
        }
        //  有条件时，返回构建器闭包（when()会执行）
        return function($query) use ($whereConditions) {
            // 检查是否有关联查询条件
            if (isset($whereConditions['relation'])) {
                // 分离主表条件和关联表条件
                $mainConditions = array_filter(
                    $whereConditions,
                    fn($k) => $k !== 'relation',
                    ARRAY_FILTER_USE_KEY
                );
                // 应用主表条件
                !empty($mainConditions) && $query->where($mainConditions);
            // 应用关联表条件
            RelationQueryApplier::applyRelationWhere($query, $whereConditions['relation']);
            } else {
                // 只有主表条件，直接应用
                $query->where($whereConditions);
            }
            return $query;
        };
    }


    /**
     * 解析排序条件（支持主表+关联表）
     * @param array $data 请求数据数组
     * @param bool $useBuilder 是否返回构建器格式，默认false返回原始数组
     * @return array|\Closure 无论哪种模式，无排序条件时都默认主键倒序。useBuilder=true时返回闭包格式
     */
    public function parseOrder(array $data, bool $useBuilder = false)
    {
        // 使用原有工具类解析排序条件
        $orderConditions = OrderConditionParser::parse($data, $this->getOrderableFields(), $this);
        // 如果没有排序条件，应用默认排序：主键倒序（无论哪种模式都生效）
        $hasOrder = !empty($orderConditions);
        if (!$hasOrder) {
            $orderConditions = [
                'field' => $this->getKeyName(), // 获取主键字段名
                'direction' => 'desc'
            ];
            $hasOrder = true; // 标记为有排序条件
        }
        //  如果不使用构建器模式，直接返回原始格式（包含默认排序）
        if (!$useBuilder) {
            return $orderConditions;
        }
        //  返回构建器闭包（总是执行，因为至少有默认排序）
        return function($query) use ($orderConditions) {
            // 检查是否是关联表排序
            isset($orderConditions['type'])
                ? RelationQueryApplier::applyRelationOrder($query, $orderConditions, $this)
                : $query->orderBy($orderConditions['field'], $orderConditions['direction']);
            return $query;
        };
    }

    /**
     * 多表模糊搜索
     * @param $query
     * @param string|null $value 搜索关键词
     * @return mixed
     */
    public function scopeWhereMultiLike($query, $value = null)
    {
        return SearchQueryBuilder::apply($query, $value, $this->getSearchableFields(), $this);
    }


    /**
     * 获取where筛选白名单字段 - 子类中定义 protected $whereableFields = []
     * 示例定义：protected $whereableFields = ['id', 'status', 'name', 'email', 'create_time'];
     * @return array 返回可用于where查询的字段数组
     * 示例输出：['id', 'status', 'name', 'email', 'create_time']
     */
    public function getWhereableFields(): array
    {
        return property_exists($this, 'whereableFields') ? $this->whereableFields : [];
    }

    /**
     * 获取order排序白名单字段 - 子类中定义 protected $orderableFields = []
     * 示例定义：protected $orderableFields = ['id', 'create_time', 'update_time', 'name'];
     * @return array 返回可用于排序的字段数组
     * 示例输出：['id', 'create_time', 'update_time', 'name']
     */
    public function getOrderableFields(): array
    {
        return property_exists($this, 'orderableFields') ? $this->orderableFields : [];
    }

    /**
     * 获取模糊查询白名单字段 - 子类中定义 protected $searchableFields = []
     * 示例定义：protected $searchableFields = ['name', 'email', 'description', 'content'];
     * @return array 返回可用于模糊查询的字段数组
     * 示例输出：['name', 'email', 'description', 'content']
     */
    public function getSearchableFields(): array
    {
        return property_exists($this, 'searchableFields') ? $this->searchableFields : [];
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




}
