<?php
declare(strict_types=1);

namespace App\Services\System\demo\Actions;

use App\Services\System\demo\Repositories\MenuRepositoryInterface;
use App\Services\System\demo\DTO\MenuDTO;
use App\Models\System\SysMenusModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 创建菜单Action - 优化版
 */
class CreateMenuAction
{
    public function __construct(
        private MenuRepositoryInterface $menuRepository,
        private SysMenusModel $menuModel  // 直接使用Model进行验证
    ) {}

    /**
     * 执行创建菜单
     */
    public function execute(array $data): MenuDTO
    {
        // 直接在Action中进行简单验证
        $this->validateCreateData($data);

        DB::beginTransaction();
        try {
            // 创建菜单
            $menu = $this->menuRepository->create($data);

            // 处理权限关联
            if (!empty($data['permission_ids'])) {
                $this->menuRepository->syncPermissions($menu->id, $data['permission_ids']);
            }

            DB::commit();

            // 重新加载关联数据
            $menu->load(['permissions']);

            Log::info('菜单创建成功', ['menu_id' => $menu->id, 'menu_code' => $menu->menu_code]);

            return MenuDTO::fromModel($menu);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('菜单创建失败', ['data' => $data, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 验证创建菜单数据 - 直接在Action中处理
     */
    private function validateCreateData(array $data): void
    {
        // 使用Model的BaseModel方法验证唯一性
        if (!$this->menuModel->isFieldUnique(['menu_code' => $data['menu_code']])) {
            paramError("菜单标识码 {$data['menu_code']} 已存在");
        }

        // 验证必填字段
        $requiredFields = ['menu_code', 'menu_name', 'type'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                paramError("字段 {$field} 不能为空");
            }
        }

        // 验证父级菜单
        $parentId = $data['parent_id'] ?? 0;
        if ($parentId > 0) {
            $parentMenu = $this->menuRepository->findById($parentId);
            if (!$parentMenu) {
                paramError("父级菜单ID {$parentId} 不存在");
            }
        }

        // 验证枚举值
        $this->validateEnums($data);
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