<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use App\Models\Notice\NoticeReadModel;

/**
 * 标记通知为已读
 */
class MarkRead
{
    public function __construct(
        protected NoticeModel $noticeModel,
        protected NoticeReadModel $readModel
    ) {}

    public function handle(array $data): bool
    {
        $noticeId = $data['notice_id'];
        $userId = $data['user_id'] ?? 0;
        
        $userId > 0 || paramError('用户ID不能为空');
        
        $exists = $this->readModel
            ->where('notice_id', $noticeId)
            ->where('user_id', $userId)
            ->exists();
        
        if (!$exists) {
            $this->readModel->create([
                'notice_id' => $noticeId,
                'user_id' => $userId,
                'read_time' => now()->timestamp * 1000
            ]);
            
            $this->noticeModel->where('id', $noticeId)->increment('read_count');
        }
        
        return true;
    }
}
