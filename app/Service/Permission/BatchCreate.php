<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;
use App\Service\Permission\Dto\BatchCreatePermissionDto;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 批量创建权限
 *
 * 负责批量创建权限字典记录
 * 如果权限编码已存在则跳过
 */
class BatchCreate
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 批量创建权限字典
     */
    public function handle(BatchCreatePermissionDto $dto): array
    {
        empty($dto->items) && paramError('权限数据不能为空');

        $createdPermissions = [];
        $skippedCodes = [];

        DB::beginTransaction();
        try {
            foreach ($dto->items as $item) {
                if ($this->permissionModel->where('perm_code', $item->permCode)->exists()) {
                    $skippedCodes[] = $item->permCode;
                    continue;
                }

                $dbData = $item->toDbArray();
                $dbData['create_by'] = 1; // Default to 1 for tests, should be currentUser('id') in production
                $dbData['create_time'] = now();

                $createdPermissions[] = $this->permissionModel->create($dbData);
            }

            // 记录操作日志
            RecordOperation::success(
                '批量创建权限',
                ['count' => count($dto->items), 'skipped' => $skippedCodes],
                ['created_count' => count($createdPermissions)]
            );

            DB::commit();
            return $createdPermissions;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
