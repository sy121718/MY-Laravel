<?php
declare(strict_types=1);

namespace App\Service\Menu;

use App\Models\Menu\SysMenusModel;
use App\Models\Permission\SysPermissionDictModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 为菜单分配权限
 */
class AssignPermissions
{
    public function __construct(
        protected SysMenusModel $menusModel,
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 为菜单分配权限
     * @param int $menuId 菜单ID
     * @param array $permissionIds 权限ID数组
     * @return array
     */
    public function handle(int $menuId, array $permissionIds): array
    {
        $menuId > 0 || paramError('菜单ID不能为空');
        !empty($permissionIds) || paramError('权限ID不能为空');

        $menu = $this->menusModel->find($menuId);
        !$menu && paramError('菜单不存在');

        // 验证权限是否存在
        $permissions = $this->permissionModel->whereIn('id', $permissionIds)->get();
        $permissions->count() === count($permissionIds) || paramError('部分权限不存在');

        // 获取旧的权限ID
        $oldPermissionIds = $menu->permissions()->pluck('id')->toArray();

        DB::beginTransaction();

        try {
            // 同步权限关联
            $menu->permissions()->sync($permissionIds);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        // 记录操作日志
        RecordOperation::success(
            '为菜单分配权限',
            ['menu_id' => $menuId, 'old_permission_ids' => $oldPermissionIds],
            ['menu_id' => $menuId, 'new_permission_ids' => $permissionIds]
        );

        return ['menu_id' => $menuId, 'permission_ids' => $permissionIds];
    }
}
