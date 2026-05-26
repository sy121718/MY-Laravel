<?php
declare(strict_types=1);

namespace App\Domains\System\Notice\Logic\SetTargets;

/**
 * 目标数据构建器 - 构建批量插入的目标数据
 */
class TargetBuilder
{
    /**
     * 构建全员通知目标
     */
    public static function buildAllUsers(int $noticeId, int $targetType): array
    {
        return [[
            'notice_id' => $noticeId,
            'target_type' => $targetType,
            'target_id' => null
        ]];
    }

    /**
     * 构建指定目标数据
     */
    public static function buildSpecificTargets(int $noticeId, int $targetType, array $targetIds): array
    {
        $targets = [];
        foreach ($targetIds as $targetId) {
            $targets[] = [
                'notice_id' => $noticeId,
                'target_type' => $targetType,
                'target_id' => $targetId
            ];
        }
        return $targets;
    }
}
