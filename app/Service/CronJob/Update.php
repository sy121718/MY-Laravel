<?php
declare(strict_types=1);

namespace App\Service\CronJob;

use App\Models\CronJob\SysCronJobModel;
use App\Service\CronJob\Dto\UpdateCronJobDto;

/**
 * 更新定时任务
 */
class Update
{
    public function __construct(
        protected SysCronJobModel $cronJobModel
    ) {}

    /**
     * 更新任务
     */
    public function handle(UpdateCronJobDto $dto): array
    {
        $job = $this->cronJobModel->find($dto->id);
        !$job && paramError('任务不存在');

        $updateData = $dto->toDbArrayFiltered();
        unset($updateData['id']); // 移除 id 字段
        $updateData['update_time'] = now();

        $job->update($updateData);

        return UpdateCronJobDto::dbToFront($job->fresh()->toArray());
    }
}
