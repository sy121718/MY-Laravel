<?php

namespace App\Utils\Timestamp;

use Carbon\Carbon;

/**
 * 时间戳转换工具（静态工具类）
 * 
 * 功能：处理时间戳与时间字符串的相互转换
 */
class TimestampConverter
{
    /**
     * 转换时间戳值（时间字符串 -> 毫秒时间戳）
     * 
     * @param string $field 字段名
     * @param mixed $value 字段值
     * @param object $model 模型实例
     * @return mixed 转换后的值
     * 
     * 示例：'2024-01-01 12:00:00' -> 1704067200000
     */
    public static function convertValue(string $field, $value, object $model)
    {
        // 检查是否是时间戳字段
        if (!static::isTimestampField($field, $model)) {
            return $value;
        }

        // 如果是时间字符串，转换为毫秒时间戳
        if (is_string($value) && !is_numeric($value)) {
            return strtotime($value) * 1000;
        }

        // 其他情况直接返回
        return $value;
    }

    /**
     * 检查是否是时间戳字段
     * 
     * @param string $field 字段名
     * @param object $model 模型实例
     * @return bool
     */
    public static function isTimestampField(string $field, object $model): bool
    {
        $timestampFields = static::getTimestampFields($model);
        return in_array($field, $timestampFields);
    }

    /**
     * 获取模型的时间戳字段列表
     * 
     * @param object $model 模型实例
     * @return array
     */
    protected static function getTimestampFields(object $model): array
    {
        // 获取默认的时间戳字段
        $defaultFields = [
            'create_time', 'update_time', 'last_login_time', 'register_at',
            'last_login_at', 'login_time', 'last_active_time', 'expires_at',
            'start_time', 'end_time', 'publish_time', 'expire_time',
            'send_time', 'operation_time', 'attempt_time', 'reset_time'
        ];

        // 检查模型是否定义了时间戳字段
        if (property_exists($model, 'timestampFields') && is_array($model->timestampFields)) {
            return $model->timestampFields;
        }

        // 返回默认字段
        return $defaultFields;
    }

    /**
     * 智能判断并转换时间戳
     */
    public static function smartConvert($value): ?Carbon
    {
        if (!is_numeric($value) || $value <= 0) {
            return null;
        }

        // 智能判断是毫秒时间戳还是秒时间戳
        if ($value > 1000000000000) {
            return Carbon::createFromTimestamp($value / 1000);
        } else {
            return Carbon::createFromTimestamp($value);
        }
    }
}
