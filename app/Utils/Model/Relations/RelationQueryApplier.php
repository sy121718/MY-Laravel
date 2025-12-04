<?php

namespace App\Utils\Model\Relations;

/**
 * 关联查询应用器（静态工具类）
 * 
 * 功能：应用关联条件和关联排序到查询构建器-返回组装好的构造器
 */
class RelationQueryApplier
{
    /**
     * 应用关联条件（whereHas 方式）
     * 
     * @param object $query 查询构建器
     * @param array $conditions 关联条件数组
     * @return object
     */
    public static function applyRelationWhere(object $query, array $conditions): object
    {
        foreach ($conditions as $relation => $whereConditions) {
            $query->whereHas($relation, function($subQuery) use ($whereConditions) {
                $subQuery->where($whereConditions);
            });
        }
        return $query;
    }

    /**
     * 应用关联排序
     * @param object $query 查询构建器
     * @param array $orderInfo 排序信息
     * @param object $model 模型实例
     * @return object
     */
    public static function applyRelationOrder(object $query, array $orderInfo, object $model): object
    {
        if (empty($orderInfo) || ($orderInfo['type'] ?? '') !== 'relation') {
            return $query;
        }
        $relation = $orderInfo['relation'];
        $field = $orderInfo['field'];
        $direction = $orderInfo['direction'];
        
        // 获取关联信息
        $relationInstance = $model->$relation();
        $relationTable = $relationInstance->getRelated()->getTable();
        $relationType = class_basename(get_class($relationInstance));
        
        // 根据关联类型确定连接条件
        if ($relationType === 'HasOne' || $relationType === 'HasMany') {
            return static::applyHasRelationOrder($query, $model, $relationInstance, $relationTable, $field, $direction);
        } elseif ($relationType === 'BelongsTo') {
            return static::applyBelongsToRelationOrder($query, $model, $relationInstance, $relationTable, $field, $direction);
        }
        
        return $query;
    }

    /**
     * 应用HasOne/HasMany关联排序
     */
    protected static function applyHasRelationOrder(
        object $query, 
        object $model, 
        object $relationInstance, 
        string $relationTable, 
        string $field, 
        string $direction
    ): object {
        $foreignKey = $relationInstance->getForeignKeyName();
        $ownerKey = $relationInstance->getLocalKeyName();
        
        return $query
            ->leftJoin(
                $relationTable,
                $model->getTable() . '.' . $ownerKey,
                '=',
                $relationTable . '.' . $foreignKey
            )
            ->orderBy($relationTable . '.' . $field, $direction)
            ->select($model->getTable() . '.*')
            ->distinct(); // 防止 HasMany 产生重复行
    }

    /**
     * 应用BelongsTo关联排序
     */
    protected static function applyBelongsToRelationOrder(
        object $query, 
        object $model, 
        object $relationInstance, 
        string $relationTable, 
        string $field, 
        string $direction
    ): object {
        $foreignKey = $relationInstance->getForeignKeyName();
        $ownerKey = $relationInstance->getOwnerKeyName();
        
        return $query
            ->leftJoin(
                $relationTable,
                $model->getTable() . '.' . $foreignKey,
                '=',
                $relationTable . '.' . $ownerKey
            )
            ->orderBy($relationTable . '.' . $field, $direction)
            ->select($model->getTable() . '.*');
    }

}
