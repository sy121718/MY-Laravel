<?php
declare(strict_types=1);

namespace App\common\Utils\Model\QueryBuilder;

/**
 * 单表查询条件解析器
 *
 * 功能：解析前端传来的查询条件（只支持主表）
 * 返回格式：[['field', 'operator', 'value'], ...]
 *
 * 支持的操作符：=, !=, >, >=, <, <=
 */
class WhereConditionParser
{
    /**
     * 解析查询条件（单表）
     *
     * @param array $data 前端传参
     * @param array $whereableFields 可查询字段配置
     * @return array [['field', 'operator', 'value'], ...]
     */
    public static function parse(array $data, array $whereableFields): array
    {
        $conditions = [];

        foreach ($whereableFields as $paramKey => $config) {
            // 简写配置：'status' => 等价于 ['field' => 'status', 'operator' => '=']
            if (is_int($paramKey)) {
                $fieldName = $config;
                $operator = '=';
                $paramKey = $config;
            } else {
                $fieldName = $config['field'] ?? $paramKey;
                $operator = $config['operator'] ?? '=';
            }

            // 跳过不存在的参数或空值
            if (!isset($data[$paramKey]) || $data[$paramKey] === '' || $data[$paramKey] === null) {
                continue;
            }

            $value = $data[$paramKey];
            $conditions[] = [$fieldName, $operator, $value];
        }

        return $conditions;
    }
}
