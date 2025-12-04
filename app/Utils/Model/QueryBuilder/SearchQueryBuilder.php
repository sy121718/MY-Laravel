<?php

namespace App\Utils\Model\QueryBuilder;

use App\Utils\Model\Relations\RelationFieldValidator;

/**
 * 模糊搜索查询构建器（静态工具类）
 * 
 * 功能：构建跨表模糊搜索查询，支持全文索引和LIKE降级
 */
class SearchQueryBuilder
{
    /**
     * 应用多表模糊搜索
     * 
     * @param object $query 查询构建器
     * @param string|null $value 搜索关键词
     * @param array $mainFields 主表可搜索字段
     * @param object $model 模型实例
     * @return object
     */
    public static function apply(object $query, ?string $value, array $mainFields, object $model): object
    {
        if (empty($value)) {
            return $query;
        }
        
        // 从环境配置读取是否启用全文索引（默认关闭，需手动开启），自己没写全文索引报错就自己去死啦
        $useFullText = env('DB_FULLTEXT_ENABLED', false);
        // 获取关联表可搜索字段配置
        $relationFieldsConfig = static::getRelationSearchableFieldsConfig($model);
        return $query->where(function($q) use ($mainFields, $relationFieldsConfig, $value, $useFullText) {
            if ($useFullText && !empty($mainFields)) {
                try {
                    $q->orWhereFullText($mainFields, $value, ['mode' => 'boolean']);
                } catch (\Exception $e) {
                    // 全文索引失败，降级为 LIKE
                    static::applyLikeSearch($q, $mainFields, $value);
                }
            } else {
                static::applyLikeSearch($q, $mainFields, $value);
            }
            
            // 关联表搜索：优先使用全文索引
            
            foreach ($relationFieldsConfig as $relation => $fields) {
                
                $q->orWhereHas($relation, function($subQuery) use ($fields, $value, $useFullText, $relation) {
                    
                    if ($useFullText && !empty($fields)) {
                        try {
                            $subQuery->whereFullText($fields, $value, ['mode' => 'boolean']);
                        } catch (\Exception $e) {
                            // 全文索引失败，降级为 LIKE
                            static::applyLikeSearchToSubQuery($subQuery, $fields, $value);
                        }
                    } else {
                        static::applyLikeSearchToSubQuery($subQuery, $fields, $value);
                    }
                });
            }
            
        });
    }

    /**
     * 应用LIKE搜索到主查询
     */
    protected static function applyLikeSearch(object $query, array $fields, string $value): void
    {
        foreach ($fields as $field) {
            $query->orWhere($field, 'like', "%{$value}%");
        }
    }

    /**
     * 应用LIKE搜索到子查询
     */
    protected static function applyLikeSearchToSubQuery(object $subQuery, array $fields, string $value): void
    {
        $subQuery->where(function($sq) use ($fields, $value) {
            foreach ($fields as $field) {
                $sq->orWhere($field, 'like', "%{$value}%");
            }
        });
    }

    /**
     * 获取关联表可搜索字段配置（自动从关联模型读取）
     * 
     * @param object $model 模型实例
     * @return array ['billing' => ['email', 'phone'], 'products' => ['sku']]
     */
    protected static function getRelationSearchableFieldsConfig(object $model): array
    {
        $config = [];
        $relations = static::getSearchableRelations($model);
        
        
        foreach ($relations as $relation) {
            
            $fields = RelationFieldValidator::getRelationFields($model, $relation, 'searchable');
            
            
            if (!empty($fields)) {
                $config[$relation] = $fields;
            } else {
            }
        }
        
        
        return $config;
    }

    /**
     * 获取支持搜索的关联列表
     * 
     * @param object $model 模型实例
     * @return array ['billing', 'shipping', 'products']
     */
    protected static function getSearchableRelations(object $model): array
    {
        
        // 使用反射获取属性值（包括protected属性）
        try {
            $reflection = new \ReflectionClass($model);
            if ($reflection->hasProperty('searchableRelations')) {
                $property = $reflection->getProperty('searchableRelations');
                $property->setAccessible(true);
                $relations = $property->getValue($model);
                
                
                return is_array($relations) ? $relations : [];
            }
        } catch (\Exception $e) {
        }
        
        // 降级：尝试直接访问
        $relations = property_exists($model, 'searchableRelations') 
            ? $model->searchableRelations 
            : [];
        // 确保总是返回数组类型（防止 null 值）
        return is_array($relations) ? $relations : [];
    }
}
