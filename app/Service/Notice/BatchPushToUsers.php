<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeTargetModel;

/**
 * 批量推送通知给指定用户
 */
class BatchPushToUsers
{
    public function __construct(
        protected NoticeTargetModel $targetModel
    ) {}

    public function handle(array $data): int
    {
        $noticeId = $data['notice_id'];
        $targetUsers = $data['target_users'];
        
        $targets = [];
        foreach ($targetUsers as $userId) {
            $targets[] = [
                'notice_id' => $noticeId,
                'target_type' => 4, // 指定用户
                'target_id' => $userId
            ];
        }
        
        $this->targetModel->insert($targets);
        
        return count($targetUsers);
    }
}
