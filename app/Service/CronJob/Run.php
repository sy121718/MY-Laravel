<?php

declare(strict_types=1);

namespace App\Service\CronJob;

use App\Models\CronJob\SysCronJobModel;
use App\Service\CronJob\Dto\RunCronJobDto;
use Illuminate\Support\Facades\Process;

/**
 * 立即执行定时任务
 */
class Run
{
    public function __construct(
        protected SysCronJobModel $cronJobModel
    ) {}

    public function handle(int $id): array
    {
        $job = $this->cronJobModel->find($id);
        !$job && paramError('定时任务不存在');

        // 检查任务状态
        if ($job->status != 1) {
            paramError('任务未启用，无法执行');
        }

        // 执行命令
        try {
            $process = Process::run($job->command);
            $output = $process->output();
            $errorOutput = $process->errorOutput();

            return [
                'job_id' => $job->id,
                'job_name' => $job->name,
                'exit_code' => $process->exitCode(),
                'output' => $output,
                'error_output' => $errorOutput,
                'success' => $process->successful(),
            ];
        } catch (\Exception $e) {
            paramError('执行任务失败: ' . $e->getMessage());
        }
    }
}
