<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleModel;
use App\Models\Menu\SysMenusModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 为角色分配菜单
 */
class AssignMenus
{
    public function __construct(
        protected SysRoleModel $roleModel,
        protected SysMenusModel $menusModel
    ) {}

    /**
     * 为角色分配菜单
     * @param int $roleId 角色ID
     * @param array $menuIds 菜单ID数组
     * @return array
     */
    public function handle(int $roleId, array $menuIds): array
    {
        $roleId > 0 || paramError('角色ID不能为空');
        !empty($menuIds) || paramError('菜单ID不能为空');

        $role = $this->roleModel->find($roleId);
        !$role && paramError('角色不存在');

        // 验证菜单是否存在
        $menus = $this->menusModel->whereIn('id', $menuIds)->get();
        $menus->count() === count($menuIds) || paramError('部分菜单不存在');

        // 获取旧的菜单ID
        $oldMenuIds = $role->menus()->pluck('id')->toArray();

        DB::beginTransaction();

        try {
            // 同步菜单关联
            $role->menus()->sync($menuIds);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        // 记录操作日志
        RecordOperation::success(
            '为角色分配菜单',
            ['role_id' => $roleId, 'old_menu_ids' => $oldMenuIds],
            ['role_id' => $roleId, 'new_menu_ids' => $menuIds]
        );

        return ['role_id' => $roleId, 'menu_ids' => $menuIds];
    }
}
