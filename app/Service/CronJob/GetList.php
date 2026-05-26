<?php
declare(strict_types=1);

namespace App\Service\CronJob;

use App\Models\CronJob\SysCronJobModel;

/**
 * 获取定时任务列表
 */
class GetList
{
    public function __construct(
        protected SysCronJobModel $cronJobModel
    ) {}

    /**
     * 获取列表
     * @param array $data 查询参数
     * @return mixed 分页结果
     */
    public function handle(array $data): mixed
    {
        $search = $data['search'] ?? null;

        return $this->cronJobModel
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->cronJobModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}
