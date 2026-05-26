<?php
declare(strict_types=1);

namespace App\common\Utils\Model\QueryBuilder;

/**
 * 单表排序条件解析器
 *
 * 功能：解析前端传来的排序条件
 * 格式：sort[field]=create_time&sort[direction]=desc
 */
class OrderConditionParser
{
    private const VALID_DIRECTIONS = ['asc', 'desc', 'ASC', 'DESC'];

    /**
     * 解析排序条件
     *
     * @param array $data 前端传参
     * @param array $orderableFields 可排序字段白名单
     * @return array ['field' => 'xxx', 'direction' => 'asc'] 或空数组
     */
    public static function parse(array $data, array $orderableFields): array
    {
        $sort = $data['sort'] ?? null;

        if (!is_array($sort) || empty($sort) || empty($orderableFields)) {
            return [];
        }

        $field = $sort['field'] ?? null;
        $direction = $sort['direction'] ?? 'asc';

        if (!$field || !in_array($field, $orderableFields)) {
            return [];
        }

        // 验证 direction，只允许 asc/desc
        $direction = strtolower($direction);
        if (!in_array($direction, ['asc', 'desc'])) {
            $direction = 'asc';
        }

        return ['field' => $field, 'direction' => $direction];
    }
}
