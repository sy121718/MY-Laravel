<?php
declare(strict_types=1);

namespace App\Service\Menu;

use App\Models\Menu\SysMenuPermissionModel;
use App\Models\Menu\SysMenusModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

class BatchDelete
{
    public function __construct(
        protected SysMenusModel $menuModel,
        protected SysMenuPermissionModel $menuPermissionModel
    ) {}

    /**
     * 批量删除菜单
     */
    public function handle(array $data): int
    {
        $ids = $data['ids'] ?? [];
        empty($ids) && paramError('请选择要删除的菜单');

        // 获取要删除的菜单信息（用于日志）
        $menusToDelete = $this->menuModel->whereIn('id', $ids)->get()->toArray();

        DB::beginTransaction();

        try {
            $deletedCount = 0;
            foreach ($ids as $id) {
                $menu = $this->menuModel->find($id);
                if (!$menu) continue;

                $isDirectory = ($menu->type === 'directory' || $menu->type === 0);
                if ($isDirectory) {
                    $this->menuModel->where('parent_id', $id)->update(['parent_id' => 0]);
                    $this->menuPermissionModel->where('menu_id', $id)->delete();
                    $deletedCount += $this->menuModel->where('id', $id)->delete();
                } else {
                    $menuIds = $this->getMenuAndChildrenIds($id);
                    $this->menuPermissionModel->whereIn('menu_id', $menuIds)->delete();
                    $deletedCount += $this->menuModel->whereIn('id', $menuIds)->delete();
                }
            }

            // 记录操作日志
            RecordOperation::success(
                '批量删除菜单',
                ['ids' => $ids, 'deleted_menus' => $menusToDelete],
                ['count' => $deletedCount]
            );

            DB::commit();
            return $deletedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function getMenuAndChildrenIds(int $menuId): array
    {
        $ids = [$menuId];
        $children = $this->menuModel->where('parent_id', $menuId)->pluck('id')->toArray();
        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getMenuAndChildrenIds($childId));
        }
        return $ids;
    }
}
