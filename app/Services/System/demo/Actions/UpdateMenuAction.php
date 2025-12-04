<?php
declare(strict_types=1);

namespace App\Services\System\demo\Actions;

use App\Services\System\demo\Repositories\MenuRepositoryInterface;
use App\Services\System\demo\DTO\MenuDTO;
use App\Models\System\SysMenusModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 更新菜单Action - 优化版
 */
class UpdateMenuAction
{
    public function __construct(
        private MenuRepositoryInterface $menuRepository,
        private SysMenusModel $menuModel  // 直接使用Model进行验证
    ) {}

    /**
     * 执行更新菜单
     */
    public function execute(int $id, array $data, array $permissionIds = []): MenuDTO
    {
        // 直接在Action中进行验证
        $this->validateUpdateData($id, $data);

        DB::beginTransaction();
        try {
            // 更新菜单
            $menu = $this->menuRepository->update($id, $data);

            // 处理权限关联
            if (!empty($permissionIds)) {
                $this->menuRepository->syncPermissions($menu->id, $permissionIds);
            }

            DB::commit();

            // 重新加载关联数据
            $menu->load(['permissions']);

            Log::info('菜单更新成功', ['menu_id' => $menu->id]);

            return MenuDTO::fromModel($menu);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('菜单更新失败', ['menu_id' => $id, 'data' => $data, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 验证更新菜单数据 - 直接在Action中处理
     */
    private function validateUpdateData(int $id, array $data): void
    {
        // 检查菜单是否存在
        $menu = $this->menuRepository->findById($id);
        if (!$menu) {
            paramError("菜单ID {$id} 不存在");
        }

        // 使用Model的BaseModel方法验证唯一性（排除当前菜单）
        if (!empty($data['menu_code']) && $data['menu_code'] !== $menu->menu_code) {
            if (!$this->menuModel->isFieldUnique(['menu_code' => $data['menu_code']], $id)) {
                paramError("菜单标识码 {$data['menu_code']} 已存在");
            }
        }

        // 验证父级菜单
        if (isset($data['parent_id'])) {
            $this->validateParentMenu($data['parent_id'], $id);
        }

        // 验证枚举值
        $this->validateEnums($data);
    }

    /**
     * 验证父级菜单
     */
    private function validateParentMenu(int $parentId, int $excludeId): void
    {
        if ($parentId > 0) {
            $parentMenu = $this->menuRepository->findById($parentId);
            if (!$parentMenu) {
                paramError("父级菜单ID {$parentId} 不存在");
            }

            if ($parentId === $excludeId) {
                paramError("不能将自己设为父菜单");
            }
        }
    }

    /**
     * 验证枚举值
     */
    private function validateEnums(array $data): void
    {
        if (isset($data['type'])) {
            $validTypes = ['directory', 'menu', 'button'];
            if (!in_array($data['type'], $validTypes)) {
                paramError("无效的菜单类型: {$data['type']}");
            }
        }

        if (isset($data['status'])) {
            $validStatuses = [0, 1];
            if (!in_array($data['status'], $validStatuses)) {
                paramError("无效的状态值: {$data['status']}");
            }
        }
    }
}