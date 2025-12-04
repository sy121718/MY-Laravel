<?php

namespace App\Utils\Model\QueryBuilder;

use App\Utils\Model\Relations\RelationFieldValidator;

/**
 * 排序条件解析器（静态工具类）
 * 
 * 功能：解析前端传来的排序条件，支持主表和关联表排序
 * 返回格式：
 * - 主表排序：['field' => 'create_time', 'direction' => 'desc']
 * - 关联排序：['type' => 'relation', 'relation' => 'billing', 'field' => 'email', 'direction' => 'desc']
 */
class OrderConditionParser
{

    /**
     * 解析排序条件（支持主表+关联表）
     * 
     * @param array $data 请求数据数组
     * @param array $orderableFields 主表可排序字段
     * @param object $model 模型实例
     * @return array 排序信息
     */
    public static function parse(array $data, array $orderableFields, object $model): array
    {
        $allowedDirections = ['asc', 'desc'];
        
        foreach ($data as $key => $value) {
            // 跳过特殊参数
            if (in_array($key, ['page', 'limit', 'search'])) {
                continue;
            }
            
            // 检查是否是嵌套对象（关联表排序）
            if (static::isRelationData($value)) {
                $result = static::parseRelationOrder($key, $value, $allowedDirections, $model);
                if (!empty($result)) {
                    return $result;
                }
            } else {
                $result = static::parseMainOrder($key, $value, $orderableFields, $allowedDirections);
                if (!empty($result)) {
                    return $result;
                }
            }
        }
        
        return [];
    }

    /**
     * 检查是否是关联数据（嵌套数组）
     */
    protected static function isRelationData($value): bool
    {
        return is_array($value) && !empty($value) && !static::isNumericArray($value);
    }

    /**
     * 检查是否是数字索引数组
     */
    protected static function isNumericArray(array $array): bool
    {
        return array_keys($array) === range(0, count($array) - 1);
    }

    /**
     * 解析关联表排序
     */
    protected static function parseRelationOrder(string $relation, array $value, array $allowedDirections, object $model): array
    {
        foreach ($value as $field => $direction) {
            $direction = strtolower(trim($direction));
            
            if (!in_array($direction, $allowedDirections)) {
                continue;
            }
            
            // 从关联模型读取白名单验证
            if (RelationFieldValidator::isFieldAllowed($model, $relation, $field, 'orderable')) {
                return [
                    'type' => 'relation',
                    'relation' => $relation,
                    'field' => $field,
                    'direction' => $direction
                ];
            }
        }
        
        return [];
    }

    /**
     * 解析主表排序
     */
    protected static function parseMainOrder(string $key, $value, array $orderableFields, array $allowedDirections): array
    {
        $field = trim($key);
        $direction = strtolower(trim($value));
        
        if (in_array($field, $orderableFields) && in_array($direction, $allowedDirections)) {
            return [
                'field' => $field,
                'direction' => $direction
            ];
        }
        
        return [];
    }
}
