<?php
declare(strict_types=1);

namespace App\Service\Admin\Permission;

use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;

/**
 * 移除角色
 *
 * 从管理员的角色列表中移除指定的角色
 * 保留其他未移除的角色
 *
 * @package App\Service\Admin\Permission
 */
class RevokeRole
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysRoleModel $roleModel
    ) {}

    /**
     * 移除管理员的指定角色
     *
     * @param array $data 参数，包含：
     *                    - admin_id: 管理员ID（必填）
     *                    - role_ids: 要移除的角色ID数组（必填）
     * @return array 返回移除结果，包含：
     *               - admin_id: 管理员ID
     *               - removed_role_ids: 被移除的角色ID数组
     */
    public function handle(array $data): array
    {
        $adminId = (int)($data['admin_id'] ?? 0);
        $roleIds = $data['role_ids'] ?? [];

        $adminId > 0 || paramError('管理员ID不能为空');
        !empty($roleIds) && is_array($roleIds) || paramError('角色ID不能为空');

        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在', 404);

        // 验证角色是否存在
        $roles = $this->roleModel->whereIn('id', $roleIds)->get();
        $roles->count() === count($roleIds) || paramError('部分角色不存在');

        // 从管理员的所有角色中移除指定的角色
        $currentRoleIds = $admin->roles->pluck('id')->toArray();
        $remainingRoleIds = array_diff($currentRoleIds, $roleIds);

        // 同步剩余的角色
        $admin->roles()->sync($remainingRoleIds);

        return ['admin_id' => $adminId, 'removed_role_ids' => $roleIds];
    }
}
