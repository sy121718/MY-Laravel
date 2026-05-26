<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use App\Models\Notice\NoticeReadModel;

/**
 * 获取用户通知列表
 */
class GetUserNotices
{
    public function __construct(
        protected NoticeModel $noticeModel,
        protected NoticeReadModel $readModel
    ) {}

    public function handle(array $data): array
    {
        $page = $data['page'] ?? 1;
        $limit = $data['limit'] ?? 10;
        $userId = $data['user_id'] ?? 0;
        
        $result = $this->noticeModel
            ->where('status', 1)
            ->where('expire_time', '>', now()->timestamp * 1000)
            ->when($data['notice_type_filter'] ?? null, fn($q, $v) => $q->where('notice_type', $v))
            ->orderBy('is_top', 'desc')
            ->orderBy('publish_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);
        
        // 标记已读状态
        if ($userId > 0) {
            $readNoticeIds = $this->readModel
                ->where('user_id', $userId)
                ->pluck('notice_id')
                ->toArray();
            
            $result->getCollection()->transform(function ($item) use ($readNoticeIds) {
                $item->is_read = in_array($item->id, $readNoticeIds) ? 1 : 0;
                return $item;
            });
        }
        
        return $result->toArray();
    }
}
