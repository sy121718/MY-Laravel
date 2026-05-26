<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleModel;

/**
 * 获取全部角色
 */
class AllRoles
{
    public function __construct(
        protected SysRoleModel $roleModel
    ) {}

    /**
     * 获取全部角色列表
     * @param array $data 数据
     * @return array
     */
    public function handle(array $data): array
    {
        return $this->roleModel
            ->select('id', 'role_name', 'role_code', 'remark', 'status')
            ->where('status', 1)
            ->get()
            ->toArray();
    }
}
