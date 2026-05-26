<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use App\Models\Notice\NoticeReadModel;

/**
 * 获取未读通知数量
 */
class GetUnreadCount
{
    public function __construct(
        protected NoticeModel $noticeModel,
        protected NoticeReadModel $readModel
    ) {}

    public function handle(int $userId): int
    {
        $userId > 0 || paramError('用户ID不能为空');
        
        $totalCount = $this->noticeModel
            ->where('status', 1)
            ->where('expire_time', '>', now()->timestamp * 1000)
            ->count();
        
        $readCount = $this->readModel
            ->where('user_id', $userId)
            ->count();
        
        return max(0, $totalCount - $readCount);
    }
}
