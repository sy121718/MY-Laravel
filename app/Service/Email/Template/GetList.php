<?php
declare(strict_types=1);

namespace App\Service\Email\Template;

use App\Models\Email\EmailTemplateModel;

/**
 * 获取邮件模板列表
 */
class GetList
{
    public function __construct(
        protected EmailTemplateModel $templateModel
    ) {}

    public function handle(array $data): array
    {
        $search = $data['search'] ?? null;

        return $this->templateModel
            ->with(['creator', 'updater'])
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->templateModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1)
            ->toArray();
    }
}
