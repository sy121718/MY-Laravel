<?php
declare(strict_types=1);

namespace App\Service\Admin\Permission;

use App\Models\Admin\SysAdminModel;

/**
 * 获取管理员权限
 *
 * 获取管理员的角色列表信息
 * 注意：此方法返回的是角色信息，而非权限字典
 *
 * @package App\Service\Admin\Permission
 */
class GetPermissions
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 获取管理员的权限（角色）信息
     *
     * @param int $staffId 管理员ID
     * @return array 返回角色列表，包含：
     *               - admin_id: 管理员ID
     *               - permissions: 角色数组
     */
    public function handle(int $staffId): array
    {
        $admin = $this->adminModel->with(['roles'])->find($staffId);
        !$admin && paramError('管理员不存在');

        $permissions = [];
        foreach ($admin->roles as $role) {
            $permissions[] = [
                'role_id' => $role->id,
                'role_name' => $role->role_name,
                'role_code' => $role->role_code,
            ];
        }

        return [
            'admin_id' => $staffId,
            'permissions' => $permissions
        ];
    }
}