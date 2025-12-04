<?php
declare(strict_types=1);

namespace App\Services\System\demo\Processors;

use App\Services\System\demo\Repositories\MenuRepositoryInterface;
use App\Models\System\SysAdminModel;

/**
 * 菜单权限处理器 - 处理复杂的权限逻辑
 *
 * Processor使用场景：
 * 1. 复杂的业务规则 - 多步骤的权限验证逻辑
 * 2. 跨多个Action的通用逻辑 - 权限检查在多个地方使用
 * 3. 可复用的业务算法 - 权限继承、权限冲突检查等
 *
 * 与简单验证的区别：
 * - 简单验证（字段唯一性、必填字段）→ 直接在Action中使用Model
 * - 复杂业务逻辑（权限继承、多角色验证）→ 使用Processor
 */
class MenuPermissionProcessor
{
    public function __construct(
        private MenuRepositoryInterface $menuRepository
    ) {}

    /**
     * 检查用户是否有菜单操作权限
     *
     * 复杂的权限继承逻辑：
     * - 检查用户角色
     * - 检查角色权限
     * - 检查菜单权限继承
     * - 检查上级菜单权限
     */
    public function checkMenuPermission(int $menuId, int $userId, string $operation): bool
    {
        // 1. 获取用户信息
        $user = SysAdminModel::find($userId);
        if (!$user) {
            return false;
        }

        // 2. 超级管理员直接通过
        if ($user->is_admin) {
            return true;
        }

        // 3. 检查菜单是否存在
        $menu = $this->menuRepository->findById($menuId);
        if (!$menu) {
            return false;
        }

        // 4. 获取用户的所有角色
        $userRoles = $user->roles; // 通过关联获取

        // 5. 获取菜单的权限要求
        $requiredPermissions = $menu->permissions;

        // 6. 检查用户角色是否有对应权限
        foreach ($userRoles as $role) {
            $rolePermissions = $role->permissions;

            // 检查角色是否有所需权限
            foreach ($requiredPermissions as $requiredPerm) {
                if ($rolePermissions->contains('id', $requiredPerm->id)) {
                    return true;
                }
            }
        }

        // 7. 检查父菜单权限继承
        if ($menu->parent_id > 0) {
            return $this->checkMenuPermission($menu->parent_id, $userId, 'read');
        }

        return false;
    }

    /**
     * 验证菜单权限分配是否合法
     *
     * 复杂的验证逻辑：
     * - 检查权限是否存在
     * - 检查权限类型是否匹配菜单类型
     * - 检查权限冲突
     */
    public function validatePermissionAssignment(int $menuId, array $permissionIds): void
    {
        if (empty($permissionIds)) {
            return; // 没有权限分配，无需验证
        }

        $menu = $this->menuRepository->findById($menuId);
        if (!$menu) {
            paramError("菜单ID {$menuId} 不存在");
        }

        // 根据菜单类型验证权限
        $this->validatePermissionsByMenuType($menu->type, $permissionIds);

        // 检查权限是否存在
        $this->validatePermissionsExist($permissionIds);

        // 检查权限冲突
        $this->validatePermissionConflicts($menuId, $permissionIds);
    }

    /**
     * 根据菜单类型验证权限
     */
    private function validatePermissionsByMenuType(string $menuType, array $permissionIds): void
    {
        // 按钮必须有权限
        if ($menuType === 'button' && empty($permissionIds)) {
            paramError("按钮类型菜单必须关联权限");
        }

        // 目录可以没有权限
        if ($menuType === 'directory' && !empty($permissionIds)) {
            paramError("目录类型菜单不能直接关联权限");
        }
    }

    /**
     * 验证权限是否存在
     */
    private function validatePermissionsExist(array $permissionIds): void
    {
        foreach ($permissionIds as $permissionId) {
            // 这里应该查询权限表验证权限是否存在
            // 为了简化示例，这里做基础验证
            if (!is_numeric($permissionId) || $permissionId <= 0) {
                paramError("无效的权限ID: {$permissionId}");
            }
        }
    }

    /**
     * 检查权限冲突
     */
    private function validatePermissionConflicts(int $menuId, array $permissionIds): void
    {
        // 检查是否有冲突的权限组合
        // 例如：删除权限和只读权限冲突
        $conflictingPairs = [
            ['read_only', 'delete'],
            ['read_only', 'update'],
        ];

        foreach ($conflictingPairs as $pair) {
            if (count(array_intersect($permissionIds, $pair)) > 1) {
                paramError("权限组合冲突: " . implode(' 和 ', $pair));
            }
        }
    }
}