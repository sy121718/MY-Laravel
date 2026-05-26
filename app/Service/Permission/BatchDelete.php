<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 批量删除权限
 *
 * 负责批量删除权限字典记录
 * 会级联删除所有子权限以及关联的菜单权限关系
 *
 * @package App\Service\Permission
 */
class BatchDelete
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 批量删除权限字典 - 级联删除所有子权限
     *
     * @param array $data 参数，包含：
     *                    - ids: 权限ID数组（必填）
     * @return int 返回删除的权限数量
     */
    public function handle(array $data): int
    {
        // 只有超级管理员可以批量删除权限
        $isSuperAdmin = currentUser('is_admin') == 1;
        if (!$isSuperAdmin) {
            paramError('只有超级管理员可以批量删除权限', 403);
        }

        $ids = $data['ids'] ?? [];
        empty($ids) && paramError('权限ID不能为空');

        // 获取要删除的权限信息（用于日志）
        $permissionsToDelete = $this->permissionModel->whereIn('id', $ids)->get()->toArray();

        DB::beginTransaction();
        try {
            $deletedCount = 0;
            $allDeletedIds = [];
            foreach ($ids as $id) {
                // 检查权限是否存在
                $permission = $this->permissionModel->find($id);
                if (!$permission) continue;

                // 级联删除该权限及其所有子权限
                $permIds = $this->getPermissionAndChildrenIds($id);
                $allDeletedIds = array_merge($allDeletedIds, $permIds);

                // 删除菜单权限关联
                DB::table('sys_menu_permission')->whereIn('permission_id', $permIds)->delete();

                // 删除权限
                $deletedCount += $this->permissionModel->whereIn('id', $permIds)->delete();
            }

            // 记录操作日志
            RecordOperation::success(
                '批量删除权限',
                ['ids' => $ids, 'deleted_permissions' => $permissionsToDelete],
                ['count' => $deletedCount, 'all_deleted_ids' => array_unique($allDeletedIds)]
            );

            DB::commit();
            return $deletedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 获取权限及其所有子权限ID
     */
    private function getPermissionAndChildrenIds(int $permissionId): array
    {
        $ids = [$permissionId];
        $children = $this->permissionModel->where('parent_id', $permissionId)->pluck('id')->toArray();

        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getPermissionAndChildrenIds($childId));
        }

        return $ids;
    }
}
