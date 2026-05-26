<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;

/**
 * 获取权限选项列表
 *
 * 获取权限的简化列表，用于下拉选择等场景
 * 只返回必要字段：ID、名称、编码、父ID
 *
 * @package App\Service\Permission
 */
class GetOptions
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 获取权限选项列表
     *
     * @return array 权限选项数组，包含：
     *               - id: 权限ID
     *               - permission_name: 权限名称
     *               - permission_code: 权限编码
     *               - parent_id: 父权限ID
     */
    public function handle(): array
    {
        return $this->permissionModel
            ->select('id', 'perm_name', 'perm_code', 'parent_id')
            ->where('status', 1)
            ->orderBy('route_priority', 'asc')
            ->get()
            ->toArray();
    }
}
