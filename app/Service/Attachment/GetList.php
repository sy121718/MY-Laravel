<?php
declare(strict_types=1);

namespace App\Service\Attachment;

use App\Models\Attachment\SysAttachmentModel;

/**
 * 获取附件列表
 */
class GetList
{
    public function __construct(
        protected SysAttachmentModel $attachmentModel
    ) {}

    /**
     * 获取列表
     * @param array $data 查询参数
     * @return mixed 分页结果
     */
    public function handle(array $data): mixed
    {
        $search = $data['search'] ?? null;

        return $this->attachmentModel
            ->with(['category', 'creator'])
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->attachmentModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}
