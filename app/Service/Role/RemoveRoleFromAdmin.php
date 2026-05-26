<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;
use Illuminate\Support\Facades\DB;

/**
 * 移除管理员的指定角色
 */
class RemoveRoleFromAdmin
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysRoleModel $roleModel
    ) {}

    /**
     * 移除管理员的指定角色
     * @param array $data 数据
     * @return array
     */
    public function handle(array $data): array
    {
        $adminId = (int)($data['admin_id'] ?? 0);
        $roleId = (int)($data['role_id'] ?? 0);

        $adminId > 0 || paramError('管理员ID不能为空');
        $roleId > 0 || paramError('角色ID不能为空');

        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在');

        $role = $this->roleModel->find($roleId);
        !$role && paramError('角色不存在');

        DB::beginTransaction();

        try {
            // 移除角色关联
            $admin->roles()->detach($roleId);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return ['admin_id' => $adminId, 'role_id' => $roleId];
    }
}
