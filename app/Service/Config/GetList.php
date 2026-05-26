<?php
declare(strict_types=1);

namespace App\Service\Config;

use App\Models\Config\SysConfigModel;

/**
 * 获取配置列表
 */
class GetList
{
    public function __construct(
        protected SysConfigModel $configModel
    ) {}

    /**
     * 获取配置列表
     * @param array $data
     * @return mixed
     */
    public function handle(array $data): mixed
    {
        $search = $data['search'] ?? null;

        return $this->configModel
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->configModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}
