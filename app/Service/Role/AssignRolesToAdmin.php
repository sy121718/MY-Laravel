<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;
use Illuminate\Support\Facades\DB;

/**
 * 分配角色给管理员
 */
class AssignRolesToAdmin
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysRoleModel $roleModel
    ) {}

    /**
     * 分配角色给管理员
     * @param array $data 数据
     * @return array
     */
    public function handle(array $data): array
    {
        $adminId = (int)($data['admin_id'] ?? 0);
        $roleIds = $data['role_ids'] ?? [];

        $adminId > 0 || paramError('管理员ID不能为空');
        !empty($roleIds) || paramError('角色ID不能为空');

        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在');

        // 验证角色是否存在
        $roles = $this->roleModel->whereIn('id', $roleIds)->get();
        $roles->count() === count($roleIds) || paramError('部分角色不存在');

        DB::beginTransaction();

        try {
            // 同步角色关联
            $admin->roles()->sync($roleIds);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return ['admin_id' => $adminId, 'role_ids' => $roleIds];
    }
}
