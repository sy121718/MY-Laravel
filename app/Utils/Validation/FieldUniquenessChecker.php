<?php

namespace App\Utils\Validation;

/**
 * 字段唯一性检查器
 * 
 * 功能：检查字段的唯一性约束
 */
class FieldUniquenessChecker
{
    /**
     * 检查字段唯一性（支持单字段和批量检查）
     * 
     * @param object $model 模型实例
     * @param array $conditions 条件数组 ['field' => 'value', ...] 或 ['field' => 'value'] 单字段
     * @param int|null $excludeId 排除的记录ID（用于更新时校验）
     * @return bool true=所有字段都唯一，false=存在重复
     * 
     * 示例输入：['email' => 'test@qq.com'] 或 ['username' => 'admin', 'email' => 'admin@qq.com']
     * 示例输入：123（更新用户ID为123时，排除自己）或 null（新增时）
     * 示例输出：true（邮箱不存在，可以使用） 或 false（邮箱已存在，不能使用）
     */
    public static function isUnique(object $model, array $conditions, int $excludeId = null): bool
    {
        if (empty($conditions)) {
            return true; // 无条件时默认唯一
        }
    
        $query = $model::query();
        
        // 批量添加等值条件（替代循环 where）
        $query->where($conditions);
    
        // 排除当前记录（更新场景）
        if ($excludeId !== null) {
            $query->where($model->getKeyName(), '<>', $excludeId);
        }
    
        // 一次查询判断是否存在重复（减少 DB 交互）
        return !$query->exists();
    }

}
