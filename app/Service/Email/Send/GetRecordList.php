<?php
declare(strict_types=1);

namespace App\Service\Email\Send;

use App\Models\Email\EmailSendRecordModel;

/**
 * 获取邮件发送记录列表
 */
class GetRecordList
{
    public function __construct(
        protected EmailSendRecordModel $recordModel
    ) {}

    public function handle(array $data): array
    {
        $search = $data['search'] ?? null;

        return $this->recordModel
            ->with(['creator', 'updater', 'template'])
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->recordModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1)
            ->toArray();
    }
}
