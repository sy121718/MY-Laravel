<?php

declare(strict_types=1);

namespace App\Service\CronJob;

use App\Models\CronJob\SysCronJobModel;
use Illuminate\Support\Facades\DB;

/**
 * 批量更新定时任务
 */
class BatchUpdate
{
    public function __construct(
        protected SysCronJobModel $cronJobModel
    ) {}

    public function handle(array $ids, array $data): int
    {
        if (empty($ids)) {
            paramError('请选择要更新的任务');
        }

        // 只允许更新某些字段
        $allowedFields = ['status', 'remark'];
        $updateData = array_intersect_key($data, array_flip($allowedFields));

        if (empty($updateData)) {
            paramError('没有可更新的字段');
        }

        DB::beginTransaction();
        try {
            $result = $this->cronJobModel->whereIn('id', $ids)->update($updateData);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
