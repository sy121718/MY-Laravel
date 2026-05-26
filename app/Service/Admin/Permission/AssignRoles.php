<?php
declare(strict_types=1);

namespace App\Service\Admin\Permission;

use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;

/**
 * 分配角色
 *
 * 为管理员分配角色，会替换原有的所有角色
 *
 * @package App\Service\Admin\Permission
 */
class AssignRoles
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysRoleModel $roleModel
    ) {}

    /**
     * 为管理员分配角色
     *
     * @param array $data 参数，包含：
     *                    - admin_id: 管理员ID（必填）
     *                    - role_ids: 角色ID数组（必填）
     * @return array 返回分配结果，包含：
     *               - admin_id: 管理员ID
     *               - role_ids: 分配的角色ID数组
     */
    public function handle(array $data): array
    {
        // 添加权限验证
        $isSuperAdmin = currentUser('is_admin') == 1;
        if (!$isSuperAdmin) {
            paramError('只有超级管理员可以分配角色', 403);
        }

        $adminId = (int)($data['admin_id'] ?? 0);
        $roleIds = $data['role_ids'] ?? [];

        $adminId > 0 || paramError('管理员ID不能为空');
        !empty($roleIds) || paramError('角色ID不能为空');

        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在');

        // 不能修改超级管理员的角色
        if ($admin->is_admin == 1) {
            paramError('不能修改超级管理员的角色', 403);
        }

        $roles = $this->roleModel->whereIn('id', $roleIds)->get();
        $roles->count() === count($roleIds) || paramError('部分角色不存在');

        $admin->roles()->sync($roleIds);

        return ['admin_id' => $adminId, 'role_ids' => $roleIds];
    }
}