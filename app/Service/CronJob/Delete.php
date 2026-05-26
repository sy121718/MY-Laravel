<?php
declare(strict_types=1);

namespace App\Service\CronJob;

use App\Models\CronJob\SysCronJobModel;

/**
 * 删除定时任务
 */
class Delete
{
    public function __construct(
        protected SysCronJobModel $cronJobModel
    ) {}

    /**
     * 删除任务
     * @param int $id 任务ID
     * @return bool
     */
    public function handle(int $id): bool
    {
        $job = $this->cronJobModel->find($id);
        !$job && paramError('任务不存在');

        $job->delete();

        return true;
    }
}
