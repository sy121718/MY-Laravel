<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;
use App\Service\Permission\Dto\BatchUpdatePermissionDto;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 批量更新权限
 *
 * 负责批量更新权限字典记录
 * 支持权限编码唯一性验证
 */
class BatchUpdate
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 批量更新权限字典
     */
    public function handle(BatchUpdatePermissionDto $dto): array
    {
        empty($dto->items) && paramError('权限数据不能为空');

        $updatedPermissions = [];
        $updatedIds = [];

        DB::beginTransaction();
        try {
            foreach ($dto->items as $item) {
                $permission = $this->permissionModel->find($item->id);
                if (!$permission) continue;

                if ($item->permCode && $item->permCode !== $permission->perm_code) {
                    $this->permissionModel->where('perm_code', $item->permCode)
                        ->where('id', '!=', $item->id)
                        ->exists() && paramError("权限编码 {$item->permCode} 已存在");
                }

                $updateData = $item->toDbArrayFiltered();
                unset($updateData['id']); // 移除 id 字段
                $updateData['update_time'] = now();

                $permission->update($updateData);
                $updatedPermissions[] = $permission;
                $updatedIds[] = $item->id;
            }

            // 记录操作日志
            RecordOperation::success(
                '批量更新权限',
                ['count' => count($dto->items)],
                ['updated_count' => count($updatedPermissions), 'updated_ids' => $updatedIds]
            );

            DB::commit();
            return $updatedPermissions;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
