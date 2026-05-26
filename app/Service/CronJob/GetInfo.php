<?php
declare(strict_types=1);

namespace App\Service\CronJob;

use App\Models\CronJob\SysCronJobModel;

/**
 * 获取定时任务详情
 */
class GetInfo
{
    public function __construct(
        protected SysCronJobModel $cronJobModel
    ) {}

    /**
     * 获取详情
     * @param int $id 任务ID
     * @return array 任务信息
     */
    public function handle(int $id): array
    {
        $job = $this->cronJobModel->find($id);
        !$job && paramError('任务不存在');

        return $job->toArray();
    }
}
