<?php
declare(strict_types=1);

namespace App\Services\System\demo\Actions;

use App\Services\System\demo\Repositories\MenuRepositoryInterface;
use App\Services\System\demo\DTO\BatchDeleteResultDTO;
use App\Models\System\SysMenusModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 批量删除菜单Action - 优化版
 */
class BatchDeleteMenuAction
{
    public function __construct(
        private MenuRepositoryInterface $menuRepository
    ) {}

    /**
     * 执行批量删除菜单
     */
    public function execute(array $menuIds): BatchDeleteResultDTO
    {
        if (empty($menuIds)) {
            paramError('请选择要删除的菜单');
        }

        DB::beginTransaction();
        try {
            $deletedCount = 0;
            $errors = [];

            foreach ($menuIds as $id) {
                try {
                    // 检查菜单是否存在
                    $menu = $this->menuRepository->findById($id);
                    if (!$menu) {
                        $errors[] = "菜单ID {$id} 不存在";
                        continue;
                    }

                    // 直接在Action中执行删除逻辑
                    $deleteResult = $this->deleteMenu($menu);
                    $deletedCount += $deleteResult['count'];

                } catch (\Exception $e) {
                    $errors[] = "删除菜单ID {$id} 失败: " . $e->getMessage();
                    Log::error('删除单个菜单失败', ['menu_id' => $id, 'error' => $e->getMessage()]);
                }
            }

            DB::commit();

            Log::info('批量删除菜单完成', [
                'total_requested' => count($menuIds),
                'deleted_count' => $deletedCount,
                'error_count' => count($errors)
            ]);

            return new BatchDeleteResultDTO(
                totalCount: count($menuIds),
                deletedCount: $deletedCount,
                deletedItems: [],
                errors: $errors
            );

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('批量删除菜单事务失败', ['menu_ids' => $menuIds, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 删除菜单逻辑 - 直接在Action中处理
     */
    private function deleteMenu(SysMenusModel $menu): array
    {
        if ($menu->type === 'directory') {
            return $this->deleteDirectory($menu);
        } else {
            return $this->deleteMenuWithChildren($menu);
        }
    }

    /**
     * 删除目录类型菜单
     */
    private function deleteDirectory(SysMenusModel $menu): array
    {
        // 1. 将子菜单的 parent_id 改为 0
        $childrenUpdated = $this->menuRepository->updateChildrenParentId($menu->id);

        // 2. 删除目录的权限关联
        $this->menuRepository->removeAllPermissions($menu->id);

        // 3. 删除目录本身
        $deleted = $this->menuRepository->delete($menu->id);

        return [
            'count' => $deleted,
            'type' => 'directory',
            'children_updated' => $childrenUpdated,
            'description' => "删除目录，{$childrenUpdated}个子菜单变为顶级菜单"
        ];
    }

    /**
     * 删除菜单及其所有子菜单
     */
    private function deleteMenuWithChildren(SysMenusModel $menu): array
    {
        // 1. 获取菜单及其所有子菜单ID
        $menuIds = $this->menuRepository->getChildrenIds($menu->id);

        // 2. 批量删除菜单（包括子菜单和权限关联）
        $deletedCount = $this->menuRepository->batchDelete($menuIds);

        $childCount = count($menuIds) - 1; // 子菜单数量 = 总数 - 1(主菜单)

        return [
            'count' => $deletedCount,
            'type' => 'menu',
            'menu_ids' => $menuIds,
            'description' => $childCount > 0
                ? "删除菜单及其{$childCount}个子菜单"
                : "删除菜单"
        ];
    }
}