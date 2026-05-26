<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleModel;

class GetInfo
{
    public function __construct(
        protected SysRoleModel $roleModel
    ) {}

    public function handle(int $id): array
    {
        $role = $this->roleModel
            ->with(['creator', 'updater', 'menus'])
            ->find($id);

        !$role && paramError('角色不存在');

        return $role->toArray();
    }
}
