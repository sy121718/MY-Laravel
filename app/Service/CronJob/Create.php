<?php
declare(strict_types=1);

namespace App\Service\CronJob;

use App\Models\CronJob\SysCronJobModel;
use App\Service\CronJob\Dto\CreateCronJobDto;

/**
 * 创建定时任务
 */
class Create
{
    public function __construct(
        protected SysCronJobModel $cronJobModel
    ) {}

    /**
     * 创建任务
     */
    public function handle(CreateCronJobDto $dto): array
    {
        empty($dto->jobName) && paramError('任务名称不能为空');
        empty($dto->cronExpression) && paramError('Cron表达式不能为空');
        empty($dto->command) && paramError('执行命令不能为空');

        $dbData = $dto->toDbArray();
        $dbData['job_category'] = $dbData['job_category'] ?? 'default';
        $dbData['sort_order'] = $dbData['sort_order'] ?? 0;
        $dbData['create_time'] = now();

        $job = $this->cronJobModel->create($dbData);

        return CreateCronJobDto::dbToFront($job->fresh()->toArray());
    }
}
