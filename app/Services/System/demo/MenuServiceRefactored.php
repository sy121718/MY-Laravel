<?php
declare(strict_types=1);

namespace App\Services\System\demo;

use App\Services\System\demo\Actions\GetMenuTreeAction;
use App\Services\System\demo\Actions\CreateMenuAction;
use App\Services\System\demo\Actions\UpdateMenuAction;
use App\Services\System\demo\Actions\BatchDeleteMenuAction;
use App\Services\System\demo\Repositories\MenuRepositoryInterface;
use App\Services\System\demo\DTO\MenuDTO;
use App\Services\System\demo\DTO\MenuTreeDTO;
use App\Services\System\demo\DTO\BatchDeleteResultDTO;

/**
 * 菜单管理服务 - 采用DDD架构
 *
 * 设计原则：
 * 1. 职责分离 - 只负责协调各个Action
 * 2. 返回数组 - Controller直接使用，无需额外转换
 * 3. 依赖注入 - 更容易测试和扩展
 * 4. 错误处理统一 - 在Action层处理具体错误
 */
class MenuServiceRefactored
{
    public function __construct(
        private readonly GetMenuTreeAction     $getMenuTreeAction,
        private readonly CreateMenuAction      $createMenuAction,
        private readonly UpdateMenuAction      $updateMenuAction,
        private readonly BatchDeleteMenuAction $batchDeleteMenuAction,
        private readonly MenuRepositoryInterface $menuRepository
    ) {}

    /**
     * 获取菜单树状列表
     *
     * 委托给专门的Action处理，直接返回数组供Controller使用
     */
    public function getTreeList(array $data = []): array
    {
        return $this->getMenuTreeAction->execute($data)->toArray();
    }

    /**
     * 根据ID获取菜单详情
     *
     * 直接使用Repository，返回数组格式供Controller使用
     */
    public function getInfo(int $id): array
    {
        $menu = $this->menuRepository->findById($id);
        if (!$menu) {
            paramError('菜单不存在');
        }

        // 加载关联数据
        $menu->load(['creator', 'updater', 'permissions']);

        return MenuDTO::fromModel($menu)->toArray();
    }

    /**
     * 创建菜单
     *
     * 委托给CreateMenuAction处理复杂逻辑，直接返回数组
     */
    public function create(array $data): array
    {
        return $this->createMenuAction->execute($data)->toArray();
    }

    /**
     * 从DTO创建菜单 - 新的DTO集成方式
     *
     * 直接接收DTO对象，更加类型安全
     */
    public function createFromDTO(MenuDTO $menuDTO): MenuDTO
    {
        // 转换为数据库格式数组
        $data = $menuDTO->toDatabaseArray();
        $data['permissions'] = $menuDTO->permissions;

        // 执行创建
        return $this->createMenuAction->execute($data);
    }

    /**
     * 更新菜单
     *
     * 委托给UpdateMenuAction处理，直接返回数组
     */
    public function update(int $id, array $data, array $permissionIds = []): array
    {
        return $this->updateMenuAction->execute($id, $data, $permissionIds)->toArray();
    }

    /**
     * 从DTO更新菜单 - 新的DTO集成方式
     *
     * 直接接收DTO对象，更加类型安全
     */
    public function updateFromDTO(MenuDTO $menuDTO, array $permissionIds = []): MenuDTO
    {
        // 转换为数据库格式数组
        $data = $menuDTO->toDatabaseArray();
        // 执行更新
        return $this->updateMenuAction->execute($menuDTO->id, $data, $permissionIds);
    }

    /**
     * 批量删除菜单
     *
     * 委托给BatchDeleteMenuAction处理，返回格式化的数组结果
     */
    public function batchDelete(array $data): array
    {
        $ids = $data['ids'] ?? [];
        $resultDTO = $this->batchDeleteMenuAction->execute($ids);

        // 将DTO转换为前端需要的格式
        return [
            'total' => $resultDTO->total,
            'success' => $resultDTO->success,
            'failed' => $resultDTO->failed,
            'errors' => $resultDTO->errors,
            'success_rate' => $resultDTO->total > 0
                ? round(($resultDTO->success / $resultDTO->total) * 100, 2) . '%'
                : '0%'
        ];
    }

    /**
     * 移除菜单权限关联
     *
     * 简单操作，直接使用Repository，返回布尔值
     */
    public function removePermission(int $menuId, int $permissionId): bool
    {
        return $this->menuRepository->removePermission($menuId, $permissionId);
    }
}
