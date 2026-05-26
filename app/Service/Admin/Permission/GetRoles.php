<?php
declare(strict_types=1);

namespace App\Service\Admin\Permission;

use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;

/**
 * 获取管理员角色
 *
 * 获取管理员拥有的所有角色列表
 *
 * @package App\Service\Admin\Permission
 */
class GetRoles
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 获取管理员的角色列表
     *
     * @param int $id 管理员ID
     * @return array 返回角色数组，包含：
     *               - admin_id: 管理员ID
     *               - roles: 角色详情数组
     */
    public function handle(int $id): array
    {
        $admin = $this->adminModel->find($id);
        !$admin && paramError('管理员不存在');

        $roles = $admin->roles()->get()->toArray();

        return [
            'admin_id' => $id,
            'roles' => $roles
        ];
    }
}