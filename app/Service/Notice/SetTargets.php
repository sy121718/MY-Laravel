<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use App\Models\Notice\NoticeTargetModel;
use App\Domains\System\Notice\Logic\SetTargets\TargetBuilder;

/**
 * 设置通知目标
 */
class SetTargets
{
    public function __construct(
        protected NoticeModel $noticeModel,
        protected NoticeTargetModel $targetModel
    ) {}

    public function handle(array $data): bool
    {
        $noticeId = $data['id'];
        $targetType = $data['target_type'];
        $targetIds = $data['target_ids'] ?? [];

        $notice = $this->noticeModel->find($noticeId);
        !$notice && paramError('通知不存在');

        // 清空旧目标
        $this->targetModel->where('notice_id', $noticeId)->delete();

        // 构建并插入新目标
        $targets = $targetType == 1
            ? TargetBuilder::buildAllUsers($noticeId, $targetType)
            : TargetBuilder::buildSpecificTargets($noticeId, $targetType, $targetIds);

        $this->targetModel->insert($targets);

        return true;
    }
}
