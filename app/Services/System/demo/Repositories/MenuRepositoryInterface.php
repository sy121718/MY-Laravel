<?php
declare(strict_types=1);

namespace App\Services\System\demo\Repositories;

use App\Models\System\SysMenusModel;
use Illuminate\Support\Collection;

/**
 * 菜单仓储接口 - 定义数据访问契约
 */
interface MenuRepositoryInterface
{
    /**
     * 根据ID查找菜单
     */
    public function findById(int $id): ?SysMenusModel;

    /**
     * 获取所有菜单及关联数据
     */
    public function getAllWithRelations(
        array $whereConditions,
        array $orderConditions,
        ?string $searchKeyword = null
    ): Collection;

    /**
     * 创建菜单
     */
    public function create(array $data): SysMenusModel;

    /**
     * 更新菜单
     */
    public function update(int $id, array $data): SysMenusModel;

    /**
     * 删除菜单
     */
    public function delete(int $id): bool;

    /**
     * 批量删除菜单
     */
    public function batchDelete(array $ids): int;

    /**
     * 同步菜单权限关联
     */
    public function syncPermissions(int $menuId, array $permissionIds): void;

    /**
     * 删除菜单权限关联
     */
    public function removePermission(int $menuId, int $permissionId): bool;

    /**
     * 删除菜单的所有权限关联
     */
    public function removeAllPermissions(int $menuId): void;

    /**
     * 将子菜单的父ID改为0
     */
    public function updateChildrenParentId(int $parentId, int $newParentId = 0): int;

    /**
     * 获取菜单及其所有子菜单ID
     */
    public function getChildrenIds(int $menuId): array;

    }