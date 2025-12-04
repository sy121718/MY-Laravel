<?php
declare(strict_types=1);

namespace App\Services\System\demo\Processors;

use App\Services\System\demo\Repositories\MenuRepositoryInterface;
use Illuminate\Support\Facades\Log;

/**
 * 菜单工作流处理器 - 处理复杂的业务流程逻辑
 *
 * Processor使用场景：
 * 1. 复杂的状态转换逻辑 - 菜单审批流程
 * 2. 多步骤的业务操作 - 发布、归档等
 * 3. 复杂的业务规则验证 - 工作流状态检查
 */
class MenuWorkflowProcessor
{
    public function __construct(
        private MenuRepositoryInterface $menuRepository
    ) {}

    /**
     * 处理菜单发布流程
     *
     * 复杂的发布逻辑：
     * 1. 检查菜单状态是否可发布
     * 2. 检查父菜单状态
     * 3. 检查子菜单状态
     * 4. 执行发布操作
     * 5. 记录发布日志
     * 6. 发送通知
     */
    public function publishMenu(int $menuId, int $operatorId): array
    {
        // 1. 获取菜单
        $menu = $this->menuRepository->findById($menuId);
        if (!$menu) {
            paramError("菜单ID {$menuId} 不存在");
        }

        // 2. 检查菜单状态
        $this->validateMenuForPublish($menu);

        // 3. 检查父菜单状态
        $this->validateParentMenuForPublish($menu);

        // 4. 检查子菜单状态
        $this->validateChildrenForPublish($menu);

        // 5. 执行发布操作
        $result = $this->executePublish($menu, $operatorId);

        // 6. 记录日志和通知
        $this->logPublishOperation($menu, $operatorId, $result);
        $this->notifyPublishOperation($menu, $result);

        return $result;
    }

    /**
     * 处理菜单归档流程
     */
    public function archiveMenu(int $menuId, int $operatorId): array
    {
        $menu = $this->menuRepository->findById($menuId);
        if (!$menu) {
            paramError("菜单ID {$menuId} 不存在");
        }

        // 复杂的归档检查
        $this->validateMenuForArchive($menu);
        $this->validateArchiveDependencies($menu);

        // 执行归档
        $result = $this->executeArchive($menu, $operatorId);

        return $result;
    }

    /**
     * 批量审核菜单
     */
    public function batchApproveMenus(array $menuIds, int $approverId): array
    {
        $results = [];
        $approvedCount = 0;
        $rejectedCount = 0;

        foreach ($menuIds as $menuId) {
            try {
                $result = $this->approveMenu($menuId, $approverId);
                $results[$menuId] = ['success' => true, 'message' => '审核通过'];
                $approvedCount++;
            } catch (\Exception $e) {
                $results[$menuId] = ['success' => false, 'message' => $e->getMessage()];
                $rejectedCount++;
            }
        }

        return [
            'total' => count($menuIds),
            'approved' => $approvedCount,
            'rejected' => $rejectedCount,
            'details' => $results
        ];
    }

    /**
     * 检查菜单是否可以发布
     */
    private function validateMenuForPublish($menu): void
    {
        // 检查菜单状态
        $validStatuses = ['draft', 'rejected'];
        if (!in_array($menu->status, $validStatuses)) {
            paramError("菜单状态为 {$menu->status}，无法发布");
        }

        // 检查必要字段
        $requiredFields = ['menu_name', 'menu_code', 'type'];
        foreach ($requiredFields as $field) {
            if (empty($menu->$field)) {
                paramError("菜单缺少必要字段: {$field}");
            }
        }

        // 检查按钮类型菜单的权限
        if ($menu->type === 'button') {
            $permissions = $menu->permissions;
            if ($permissions->isEmpty()) {
                paramError("按钮类型菜单必须关联权限");
            }
        }
    }

    /**
     * 检查父菜单是否可以发布
     */
    private function validateParentMenuForPublish($menu): void
    {
        if ($menu->parent_id > 0) {
            $parentMenu = $this->menuRepository->findById($menu->parent_id);
            if (!$parentMenu) {
                paramError("父菜单不存在");
            }

            if ($parentMenu->status !== 'published') {
                paramError("父菜单未发布，无法发布子菜单");
            }
        }
    }

    /**
     * 检查子菜单状态
     */
    private function validateChildrenForPublish($menu): void
    {
        $children = $this->menuRepository->getChildrenIds($menu->id);
        if (count($children) > 1) { // 大于1说明有子菜单
            paramError("菜单有子菜单，请先处理子菜单");
        }
    }

    /**
     * 执行发布操作
     */
    private function executePublish($menu, int $operatorId): array
    {
        $publishData = [
            'status' => 'published',
            'published_at' => time(),
            'published_by' => $operatorId
        ];

        $this->menuRepository->update($menu->id, $publishData);

        return [
            'menu_id' => $menu->id,
            'menu_name' => $menu->menu_name,
            'status' => 'published',
            'published_at' => $publishData['published_at'],
            'operator_id' => $operatorId
        ];
    }

    /**
     * 记录发布日志
     */
    private function logPublishOperation($menu, int $operatorId, array $result): void
    {
        Log::info('菜单发布操作', [
            'menu_id' => $menu->id,
            'menu_name' => $menu->menu_name,
            'operator_id' => $operatorId,
            'result' => $result
        ]);
    }

    /**
     * 发送发布通知
     */
    private function notifyPublishOperation($menu, array $result): void
    {
        // 这里可以发送邮件、消息等通知
        // 为了示例，这里只记录日志
        Log::info('菜单发布通知已发送', [
            'menu_id' => $menu->id,
            'menu_name' => $menu->menu_name
        ]);
    }

    /**
     * 验证菜单归档条件
     */
    private function validateMenuForArchive($menu): void
    {
        if ($menu->status === 'archived') {
            paramError("菜单已经是归档状态");
        }

        // 检查是否有关联的正在使用的功能
        // 这里可以添加更多复杂的归档检查逻辑
    }

    /**
     * 验证归档依赖
     */
    private function validateArchiveDependencies($menu): void
    {
        // 检查是否有其他菜单依赖此菜单
        // 检查是否有路由在使用此菜单
        // 检查是否有权限配置依赖此菜单
    }

    /**
     * 执行归档操作
     */
    private function executeArchive($menu, int $operatorId): array
    {
        $archiveData = [
            'status' => 'archived',
            'archived_at' => time(),
            'archived_by' => $operatorId
        ];

        $this->menuRepository->update($menu->id, $archiveData);

        return [
            'menu_id' => $menu->id,
            'menu_name' => $menu->menu_name,
            'status' => 'archived',
            'archived_at' => $archiveData['archived_at'],
            'operator_id' => $operatorId
        ];
    }

    /**
     * 审核单个菜单
     */
    private function approveMenu(int $menuId, int $approverId): array
    {
        $menu = $this->menuRepository->findById($menuId);
        if (!$menu) {
            paramError("菜单ID {$menuId} 不存在");
        }

        if ($menu->status !== 'pending_approval') {
            paramError("菜单不在待审核状态");
        }

        $approveData = [
            'status' => 'approved',
            'approved_at' => time(),
            'approved_by' => $approverId
        ];

        $this->menuRepository->update($menu->id, $approveData);

        return [
            'menu_id' => $menu->id,
            'status' => 'approved'
        ];
    }
}