<?php

namespace App\common\Utils\Model;

/**
 * 树形结构构建器（静态工具类）
 */
class TreeBuilder
{
    /**
     * 构建树形结构
     *
     * @param array $items 所有记录数组
     * @param int|null $parentId 父节点ID，null=自动识别根节点
     * @param string $parentColumn 父ID字段名
     * @return array 树形结构数组
     */
    public static function build(array $items, ?int $parentId = null, string $parentColumn = 'parent_id'): array
    {
        if (empty($items)) {
            return [];
        }

        // 自动识别根节点
        if ($parentId === null) {
            $allIds = array_column($items, 'id');
            $rootParentIds = [];
            foreach ($items as $item) {
                $itemParentId = $item[$parentColumn] ?? 0;
                if ($itemParentId == 0 || !in_array($itemParentId, $allIds)) {
                    $rootParentIds[] = $itemParentId;
                }
            }
            $parentId = !empty($rootParentIds) ? min($rootParentIds) : 0;
        }

        // 递归构建
        $tree = [];
        foreach ($items as $item) {
            if ($item[$parentColumn] == $parentId) {
                $children = static::build($items, $item['id'], $parentColumn);
                if (!empty($children)) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }

        return $tree;
    }
}
