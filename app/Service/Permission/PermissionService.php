<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;
use App\Models\Admin\SysAdminRoleModel;
use App\Models\Role\SysRoleMenuModel;
use App\Models\Menu\SysMenuPermissionModel;
use Illuminate\Support\Facades\DB;

/**
 * 权限验证服务
 *
 * 用于检查用户是否有权限访问特定API
 * 兼容旧架构中间件
 */
class PermissionService
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel,
        protected SysAdminRoleModel $adminRoleModel,
        protected SysRoleMenuModel $roleMenuModel,
        protected SysMenuPermissionModel $menuPermissionModel
    ) {}

    /**
     * 检查用户是否有权限访问指定API路径
     *
     * @param int $userId 用户ID
     * @param string $apiPath API路径
     * @param string $httpMethod HTTP方法
     * @return bool 有权限返回true，否则返回false
     */
    public function checkUserPermission(int $userId, string $apiPath, string $httpMethod): bool
    {
        // 标准化路径
        $apiPath = $this->normalizePath($apiPath);
        $httpMethod = strtoupper($httpMethod);

        // 获取用户的角色
        $roleIds = $this->adminRoleModel->where('admin_id', $userId)
            ->pluck('role_id')
            ->toArray();

        // 没有角色则无权限
        if (empty($roleIds)) {
            return false;
        }

        // 获取角色的菜单ID
        $menuIds = $this->roleMenuModel->whereIn('role_id', $roleIds)
            ->distinct()
            ->pluck('menu_id')
            ->toArray();

        // 没有菜单权限则无权限
        if (empty($menuIds)) {
            return false;
        }

        // 获取菜单关联的权限
        $permissionIds = $this->menuPermissionModel->whereIn('menu_id', $menuIds)
            ->distinct()
            ->pluck('permission_id')
            ->toArray();

        // 没有权限则无权限
        if (empty($permissionIds)) {
            return false;
        }

        // 检查是否有匹配的权限
        $hasPermission = $this->permissionModel
            ->whereIn('id', $permissionIds)
            ->where('status', 1)
            ->where(function ($query) use ($apiPath, $httpMethod) {
                $query->where('api_path', $apiPath)
                    ->orWhere('api_path', 'LIKE', $apiPath . '%')
                    ->orWhere('api_path', '*'); // 通配符权限
            })
            ->where(function ($query) use ($httpMethod) {
                $query->where('http_method', $httpMethod)
                    ->orWhere('http_method', '*'); // 通配符方法
            })
            ->exists();

        return $hasPermission;
    }

    /**
     * 标准化API路径
     *
     * @param string $path
     * @return string
     */
    private function normalizePath(string $path): string
    {
        // 移除开头的斜杠（如果有多个）
        $path = preg_replace('#^/+#', '/', $path);
        // 确保以斜杠开头
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        return $path;
    }
}
