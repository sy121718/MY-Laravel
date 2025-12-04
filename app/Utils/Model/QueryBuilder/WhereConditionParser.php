<?php

namespace App\Utils\Model\QueryBuilder;

use App\Utils\Model\Relations\RelationFieldValidator;
use App\Utils\Timestamp\TimestampConverter;

/**
 * 查询条件解析器（静态工具类）
 * 
 * 功能：解析前端传来的查询条件，支持主表和关联表
 * 返回格式：
 * - 主表条件：[['field', 'operator', 'value'], ...]
 * - 关联条件：['relation' => ['billing' => [['email', '=', 'value']]]]
 */
class WhereConditionParser
{

    /**
     * 解析查询条件（支持主表+关联表）
     * 
     * @param array $filters 前端传参
     * @param array $whereableFields 主表可查询字段
     * @param array $orderableFields 主表可排序字段（用于避免冲突）
     * @param object $model 模型实例
     * @return array 解析后的条件数组
     */
    public static function parse(array $filters, array $whereableFields, array $orderableFields, object $model): array
    {
        $conditions = [];
        $relationConditions = [];
        
        foreach ($filters as $key => $value) {
            // 跳过空值和特殊参数
            if (static::shouldSkip($value, $key)) {
                continue;
            }
            
            // 检查是否是嵌套对象（关联表数据）
            if (static::isRelationData($value)) {
                static::parseRelationConditions($key, $value, $relationConditions, $model);
            } else {
                static::parseMainConditions($key, $value, $conditions, $whereableFields, $orderableFields, $model);
            }
        }
        
        return static::formatResult($conditions, $relationConditions);
    }

    /**
     * 检查是否应该跳过该字段
     */
    protected static function shouldSkip($value, string $key): bool
    {
        return $value === '' || $value === null || in_array($key, ['page', 'limit', 'search', 'order']);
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
     * 解析关联表条件
     */
    protected static function parseRelationConditions(string $relation, array $value, array &$relationConditions, object $model): void
    {
        foreach ($value as $field => $fieldValue) {
            if ($fieldValue === '' || $fieldValue === null) continue;
            
            // 检查字段是否在关联模型白名单中
            if (!RelationFieldValidator::isFieldAllowed($model, $relation, $field, 'whereable')) {
                continue;
            }
            
            // 范围查询处理
            if (preg_match('/(.+)_(min|max)$/', $field, $matches)) {
                $baseField = $matches[1];
                $operator = $matches[2] === 'min' ? '>=' : '<=';
                $relationConditions[$relation][] = [$baseField, $operator, $fieldValue];
            } else {
                $relationConditions[$relation][] = [$field, '=', $fieldValue];
            }
        }
    }

    /**
     * 解析主表条件
     */
    protected static function parseMainConditions(string $key, $value, array &$conditions, array $whereableFields, array $orderableFields, object $model): void
    {
        // 范围查询
        $isRangeField = preg_match('/(.+)_(min|max)$/', $key, $matches);
        $baseField = $isRangeField ? $matches[1] : $key;
        
        // 检查基础字段是否在白名单中
        if (in_array($baseField, $whereableFields)) {
            // 检查是否是排序字段（避免冲突）
            if (in_array($key, $orderableFields) && in_array(strtolower($value), ['asc', 'desc'])) {
                return; // 跳过排序字段
            }
            // 处理范围查询
            if ($isRangeField) {
                $operator = $matches[2] === 'min' ? '>=' : '<=';
                $convertedValue = TimestampConverter::convertValue($baseField, $value, $model);
                $conditions[] = [$baseField, $operator, $convertedValue];
            } else {
                $convertedValue = TimestampConverter::convertValue($key, $value, $model);
                $conditions[] = [$key, '=', $convertedValue];
            }
        }
    }

    /**
     * 格式化返回结果
     */
    protected static function formatResult(array $conditions, array $relationConditions): array
    {
        // 只有主表条件（原有逻辑，不变）
        if (empty($relationConditions)) {
            return $conditions;
        }
        
        //  只有关联条件（新增）
        if (empty($conditions)) {
            return ['relation' => $relationConditions];
        }
        
        // 主表 + 关联都有（新增）
        $conditions['relation'] = $relationConditions;
        return $conditions;
    }
}
