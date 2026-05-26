<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;

/**
 * 获取通知列表
 */
class GetList
{
    public function __construct(
        protected NoticeModel $noticeModel
    ) {}

    public function handle(array $data): mixed
    {
        $search = $data['search'] ?? null;

        return $this->noticeModel
            ->with(['creator', 'updater', 'targets'])
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->noticeModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 15, ['*'], 'page', $data['page'] ?? 1);
    }
}
