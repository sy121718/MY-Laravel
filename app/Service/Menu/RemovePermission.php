<?php
declare(strict_types=1);

namespace App\Service\Menu;

use App\Models\Menu\SysMenusModel;
use App\Models\Permission\SysPermissionDictModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 删除菜单权限关联
 */
class RemovePermission
{
    public function __construct(
        protected SysMenusModel $menusModel,
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 删除菜单权限关联
     * @param int $menuId 菜单ID
     * @param int $permissionId 权限ID
     * @return array
     */
    public function handle(int $menuId, int $permissionId): array
    {
        $menuId > 0 || paramError('菜单ID不能为空');
        $permissionId > 0 || paramError('权限ID不能为空');

        $menu = $this->menusModel->find($menuId);
        !$menu && paramError('菜单不存在');

        $permission = $this->permissionModel->find($permissionId);
        !$permission && paramError('权限不存在');

        DB::beginTransaction();

        try {
            // 移除权限关联
            $menu->permissions()->detach($permissionId);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        // 记录操作日志
        RecordOperation::success(
            '删除菜单权限关联',
            ['menu_id' => $menuId, 'permission_id' => $permissionId],
            ['menu_id' => $menuId, 'permission_id' => $permissionId]
        );

        return ['menu_id' => $menuId, 'permission_id' => $permissionId];
    }
}
