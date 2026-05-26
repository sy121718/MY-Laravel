<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Admin\SysAdminRoleModel;
use App\Models\Role\SysRoleMenuModel;
use App\Models\Role\SysRoleModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

class BatchDelete
{
    public function __construct(
        protected SysRoleModel $roleModel,
        protected SysAdminRoleModel $adminRoleModel,
        protected SysRoleMenuModel $roleMenuModel
    ) {}

    public function handle(array $data): int
    {
        // 只有超级管理员可以批量删除角色
        $isSuperAdmin = currentUser('is_admin') == 1;
        if (!$isSuperAdmin) {
            paramError('只有超级管理员可以批量删除角色', 403);
        }

        $ids = $data['ids'] ?? [];
        empty($ids) && paramError('请选择要删除的角色');

        // 获取要删除的角色信息（用于日志）
        $rolesToDelete = $this->roleModel->whereIn('id', $ids)->get()->toArray();

        DB::beginTransaction();

        try {
            // Checks
            $count = $this->adminRoleModel->whereIn('role_id', $ids)->count();
            $count > 0 && paramError('角色存在关联的用户，无法删除');

            // Delete menus pivot
            $this->roleMenuModel->whereIn('role_id', $ids)->delete();

            // Delete roles
            $deletedCount = $this->roleModel->whereIn('id', $ids)->delete();

            // 记录操作日志
            RecordOperation::success(
                '批量删除角色',
                ['ids' => $ids, 'deleted_roles' => $rolesToDelete],
                ['count' => $deletedCount]
            );

            DB::commit();
            return $deletedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
