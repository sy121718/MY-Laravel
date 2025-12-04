<?php

namespace App\Utils\Model\Relations;

/**
 * 关联字段验证器（静态工具类）
 * 
 * 功能：验证关联字段是否在白名单中，自动从关联模型读取配置
 */
class RelationFieldValidator
{
    /**
     * 获取关联模型的字段配置（自动读取，无需手动定义）
     * 
     * @param object $model 主模型实例
     * @param string $relation 关联方法名 'billing'
     * @param string $type 配置类型 'whereable'|'searchable'|'orderable'
     * @return array 关联模型的字段白名单
     */
    public static function getRelationFields(object $model, string $relation, string $type = 'whereable'): array
    {
        try {
            // 1. 检查关联方法是否存在
            if (!method_exists($model, $relation)) {
                return [];
            }
            
            // 2. 获取关联实例和关联模型
            $relationInstance = $model->$relation();//获取对应的关联方法实例关联模型
            $relatedModel = $relationInstance->getRelated();//获取关联模型对象
            
            // 3. 读取关联模型的字段配置（使用getter方法）
            $methodName = 'get' . ucfirst($type) . 'Fields';
            
            // 首先尝试使用 getter 方法
            if (method_exists($relatedModel, $methodName)) {
                $fields = $relatedModel->$methodName();
            } else {
                // 降级：尝试直接访问属性
                $property = $type . 'Fields';
                $fields = property_exists($relatedModel, $property) 
                    ? $relatedModel->$property 
                    : [];
            }
            
            // 4. 确保总是返回数组类型（防止 null 值）
            if (!is_array($fields)) {
                $fields = [];
            }
            
            
            return $fields;
            
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * 检查关联字段是否在白名单中（自动从关联模型读取）
     * 
     * @param object $model 主模型实例
     * @param string $relation 关联名称 'billing'
     * @param string $field 字段名 'email' 或 'postcode_min'
     * @param string $type 类型 'whereable'|'searchable'|'orderable'
     * @return bool 是否允许
     */
    public static function isFieldAllowed(object $model, string $relation, string $field, string $type = 'whereable'): bool
    {
        // 从关联模型自动读取字段白名单
        $allowedFields = static::getRelationFields($model, $relation, $type);
        
        // 直接匹配
        if (in_array($field, $allowedFields)) {
            return true;
        }
        // 范围查询支持：检查 field_min/field_max 格式
        if (preg_match('/(.+)_(min|max)$/', $field, $matches)) {
            $baseField = $matches[1];
            return in_array($baseField, $allowedFields);
        }
        
        return false;
    }

}
