<?php

namespace App\common\Utils\Timestamp;

use Carbon\Carbon;

/**
 * 时间戳处理器（静态工具类）
 *
 * 功能：处理模型的时间戳相关操作
 */
class TimestampHandler
{
    /**
     * 字段存在性缓存（避免重复查询数据库）
     * @var array
     */
    protected static $columnCache = [];

    /**
     * 生成新的时间戳
     *
     * @return int 毫秒时间戳
     */
    public static function freshTimestamp(): int
    {
        return time() * 1000;
    }

    /**
     * 转换属性值（用于模型属性转换）
     *
     * @param string $key 属性名
     * @param mixed $value 属性值
     * @param object $model 模型实例
     * @return mixed
     */
    public static function castAttribute(string $key, $value, object $model)
    {
        // 如果是时间戳字段且是数值，进行统一时间戳处理
        if (TimestampConverter::isTimestampField($key, $model) && is_numeric($value) && $value > 0) {
            return TimestampConverter::smartConvert($value);
        }

        return $value;
    }

    /**
     * 转换为DateTime对象
     *
     * @param mixed $value 时间值
     * @return \DateTimeInterface|null
     */
    public static function asDateTime($value): ?\DateTimeInterface
    {
        // 数据库存储的都是秒级时间戳（10位），不需要判断毫秒
        // 如果有特殊业务需要存储毫秒，这里保持原有逻辑作为兼容
        if (is_numeric($value)) {
            return Carbon::createFromTimestamp($value);
        }

        if (is_string($value)) {
            try {
                return Carbon::parse($value);
            } catch (\Exception $e) {
                return null;
            }
        }

        return $value instanceof \DateTimeInterface ? $value : null;
    }

    /**
     * 序列化日期为字符串
     *
     * @param \DateTimeInterface|int $date 日期对象或时间戳
     * @return string ISO 8601 格式时间字符串
     */
    public static function serializeDate($date): string
    {
        // 如果传入的是时间戳（整数），先转换为 DateTime 对象
        if (is_numeric($date)) {
            // 智能判断是毫秒还是秒级时间戳
            $timestamp = $date > 1000000000000 ? $date / 1000 : $date;
            $date = Carbon::createFromTimestamp($timestamp);
        }

        // 确保是 DateTimeInterface 类型
        if (!$date instanceof \DateTimeInterface) {
            return '';
        }

        // 返回易读的日期时间格式：2024-12-29 10:39:07
        return $date->format('Y-m-d H:i:s');
    }

    /**
     * 处理模型创建时的时间戳
     */
    public static function handleCreating(object $model): void
    {
        // 检查模型是否启用自动填充
        $autoFillCreate = true; // 默认启用
        if (method_exists($model, 'getAutoFillCreate')) {
            $autoFillCreate = $model->getAutoFillCreate();
        }

        if ($autoFillCreate) {
            // 获取表的所有字段
            $fillable = $model->getFillable();
            $table = $model->getTable();

            // 检查表中是否有 create_by 和 update_by 字段
            $hasCreateBy = in_array('create_by', $fillable) || static::columnExists($model, 'create_by');
            $hasUpdateBy = in_array('update_by', $fillable) || static::columnExists($model, 'update_by');
            // 只有当字段存在时才填充
            if ($hasCreateBy || $hasUpdateBy) {
                // 安全地获取当前用户ID
                $adminId = null;
                try {
                    $guard = auth('admin');
                    if ($guard && $guard->check()) {
                        $adminId = $guard->id();
                    }
                } catch (\Exception $e) {
                    // 测试环境或未登录时忽略错误
                }

                // 如果无法获取用户ID（如登录过程中），跳过自动填充
                if ($adminId) {
                    // 填充 create_by（如果字段存在）
                    if ($hasCreateBy && !isset($model->create_by)) {
                        $model->create_by = $adminId;
                    }
                    // 创建时也填充 update_by（如果字段存在，创建人和更新人相同）
                    if ($hasUpdateBy && !isset($model->update_by)) {
                        $model->update_by = $adminId;
                    }
                }
            }
        }
    }

    /**
     * 处理模型更新时的时间戳
     */
    public static function handleUpdating(object $model): void
    {
        // 检查模型是否启用自动填充
        $autoFillUpdate = true; // 默认启用
        if (method_exists($model, 'getAutoFillUpdate')) {
            $autoFillUpdate = $model->getAutoFillUpdate();
        }

        if ($autoFillUpdate) {
            // 检查表中是否有 update_by 字段
            $fillable = $model->getFillable();
            $hasUpdateBy = in_array('update_by', $fillable) || static::columnExists($model, 'update_by');

            // 只有当字段存在时才填充
            if ($hasUpdateBy) {
                // 安全地获取当前用户ID
                $adminId = null;
                try {
                    $guard = auth('admin');
                    if ($guard && $guard->check()) {
                        $adminId = $guard->id();
                    }
                } catch (\Exception $e) {
                    // 测试环境或未登录时忽略错误
                }

                // 如果无法获取用户ID，跳过自动填充
                if ($adminId) {
                    $model->update_by = $adminId;
                }
            }
        }
    }

    /**
     * 检查模型的表中是否存在指定字段（带缓存）
     *
     * @param object $model 模型实例
     * @param string $column 字段名
     * @return bool
     */
    protected static function columnExists(object $model, string $column): bool
    {
        try {
            // 生成缓存键：表名.字段名
            $table = $model->getTable();
            $cacheKey = "{$table}.{$column}";
            // 检查缓存
            if (isset(static::$columnCache[$cacheKey])) {
                return static::$columnCache[$cacheKey];
            }

            // 通过 Schema 检查字段是否存在
            if (method_exists($model, 'getConnection')) {
                $connection = $model->getConnection();
                $exists = $connection->getSchemaBuilder()->hasColumn($table, $column);

                // 缓存结果（一次请求中只查询一次）
                static::$columnCache[$cacheKey] = $exists;

                return $exists;
            }

            // 如果无法通过 Schema 检查，尝试通过模型属性判断
            return property_exists($model, $column);
        } catch (\Exception $e) {
            // 检查失败时返回 false，不影响主流程
            return false;
        }
    }
}
