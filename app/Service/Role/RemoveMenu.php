<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleModel;
use App\Models\Menu\SysMenusModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 删除角色菜单关联
 */
class RemoveMenu
{
    public function __construct(
        protected SysRoleModel $roleModel,
        protected SysMenusModel $menusModel
    ) {}

    /**
     * 删除角色菜单关联
     * @param int $roleId 角色ID
     * @param int $menuId 菜单ID
     * @return array
     */
    public function handle(int $roleId, int $menuId): array
    {
        $roleId > 0 || paramError('角色ID不能为空');
        $menuId > 0 || paramError('菜单ID不能为空');

        $role = $this->roleModel->find($roleId);
        !$role && paramError('角色不存在');

        $menu = $this->menusModel->find($menuId);
        !$menu && paramError('菜单不存在');

        DB::beginTransaction();

        try {
            // 移除菜单关联
            $role->menus()->detach($menuId);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        // 记录操作日志
        RecordOperation::success(
            '删除角色菜单关联',
            ['role_id' => $roleId, 'menu_id' => $menuId],
            ['role_id' => $roleId, 'menu_id' => $menuId]
        );

        return ['role_id' => $roleId, 'menu_id' => $menuId];
    }
}
