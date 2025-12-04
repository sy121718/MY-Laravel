<?php
declare(strict_types=1);

namespace App\Services\System\demo\Repositories;

use App\Models\System\SysMenusModel;
use App\Models\System\SysMenuPermissionModel;
use Illuminate\Support\Collection;

/**
 * 菜单仓储实现 - 具体的数据访问逻辑
 */
class MenuRepository implements MenuRepositoryInterface
{
    public function __construct(
        public SysMenusModel           $menuModel,
        private SysMenuPermissionModel $menuPermissionModel
    ) {}

    public function findById(int $id): ?SysMenusModel
    {
        return $this->menuModel->find($id);
    }

    public function getAllWithRelations(
        array $whereConditions,
        array $orderConditions,
        ?string $searchKeyword = null
    ): Collection {
        return $this->menuModel
            ->with(['creator', 'permissions'])
            ->where($whereConditions)
            ->when($searchKeyword, function($query) use ($searchKeyword) {
                $query->whereMultiLike($searchKeyword);
            })
            ->orderBy($orderConditions['field'] ?? 'sort_order', $orderConditions['direction'] ?? 'asc')
            ->get();
    }

    public function create(array $data): SysMenusModel
    {
        return $this->menuModel->create($data);
    }

    public function update(int $id, array $data): SysMenusModel
    {
        $menu = $this->menuModel->find($id);
        if (!$menu) {
            paramError("菜单ID {$id} 不存在");
        }

        $menu->update($data);
        return $menu;
    }

    public function delete(int $id): bool
    {
        $menu = $this->menuModel->find($id);
        if (!$menu) {
            paramError("菜单ID {$id} 不存在");
        }

        // 删除权限关联
        $this->menuPermissionModel->where('menu_id', $id)->delete();

        return $menu->delete();
    }

    public function batchDelete(array $ids): int
    {
        // 删除权限关联
        $this->menuPermissionModel->whereIn('menu_id', $ids)->delete();

        // 删除菜单
        return $this->menuModel->whereIn('id', $ids)->delete();
    }

    public function syncPermissions(int $menuId, array $permissionIds): void
    {
        $menu = $this->menuModel->find($menuId);
        if (!$menu) {
            paramError("菜单ID {$menuId} 不存在");
        }
        $menu->permissions()->sync($permissionIds);
    }

    public function removePermission(int $menuId, int $permissionId): bool
    {
        return $this->menuPermissionModel
            ->where('menu_id', $menuId)
            ->where('permission_id', $permissionId)
            ->delete() > 0;
    }

    public function removeAllPermissions(int $menuId): void
    {
        $this->menuPermissionModel->where('menu_id', $menuId)->delete();
    }

    public function updateChildrenParentId(int $parentId, int $newParentId = 0): int
    {
        return $this->menuModel
            ->where('parent_id', $parentId)
            ->update(['parent_id' => $newParentId]);
    }

    public function getChildrenIds(int $menuId): array
    {
        $ids = [$menuId];
        $children = $this->menuModel->where('parent_id', $menuId)->pluck('id')->toArray();

        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getChildrenIds($childId));
        }

        return $ids;
    }
}
