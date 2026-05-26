<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;

/**
 * 获取权限详情
 *
 * 根据ID获取权限字典的详细信息
 *
 * @package App\Domains\System\Permission
 */
class GetInfo
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 根据ID获取权限详情
     *
     * @param int|string $id 权限ID
     * @return array 权限详情数组
     */
    public function handle($id): array
    {
        $permission = $this->permissionModel->find($id);

        !$permission && paramError('权限不存在');

        return $permission->toArray();
    }
}
