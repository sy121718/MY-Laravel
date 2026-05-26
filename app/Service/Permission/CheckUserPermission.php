<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;
use Illuminate\Support\Facades\DB;

/**
 * 检查用户权限
 *
 * 负责检查用户是否有访问指定接口的权限
 * 支持路径参数匹配（如 /api/users/{id}）
 *
 * @package App\Service\Permission
 */
class CheckUserPermission
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 检查用户是否有访问指定接口的权限
     *
     * 权限判断逻辑：
     * 1. 查找权限字典
     * 2. 接口不在字典中则视为公共接口，允许访问
     * 3. 检查权限状态和是否公开
     * 4. 检查用户的角色是否关联了该权限
     *
     * @param int $userId 用户ID
     * @param string $apiPath API路径
     * @param string $httpMethod HTTP方法（GET、POST等）
     * @return bool 有权限返回 true，否则返回 false
     */
    public function handle(int $userId, string $apiPath, string $httpMethod): bool
    {
        // 1. 查找权限
        $permission = $this->findPermission($apiPath, $httpMethod);

        // 2. 如果接口不在权限字典中，视为公共接口，允许访问
        if (!$permission) {
            return true;
        }

        // 3. 检查权限状态
        if ($permission->status !== 1) {
            return false;
        }

        // 4. 检查是否公开
        if ($permission->is_public === 1) {
            return true;
        }

        // 5. 检查用户是否有该权限
        // 用户 -> (角色 + 岗位角色) -> 菜单 -> 权限

        // 获取用户所有关联的角色ID
        $roleIds = $this->getUserAllRoleIds($userId);

        if (empty($roleIds)) {
            return false;
        }

        // 检查这些角色是否有权限
        // 路径: sys_role_menu (role_id) -> sys_menu_permission (menu_id) -> permission_id = $permission->id

        $hasPermission = DB::table('sys_role_menu')
            ->whereIn('role_id', $roleIds)
            ->join('sys_menu_permission', 'sys_role_menu.menu_id', '=', 'sys_menu_permission.menu_id')
            ->where('sys_menu_permission.permission_id', $permission->id)
            ->exists();

        return $hasPermission;
    }

    /**
     * 查找权限（支持路径参数匹配）
     */
    protected function findPermission(string $apiPath, string $httpMethod)
    {
        // 直接匹配
        $permission = $this->permissionModel
            ->where('api_path', $apiPath)
            ->where('http_method', strtoupper($httpMethod))
            ->first();

        if ($permission) {
            return $permission;
        }

        // 正则匹配 (处理 /api/users/{id} 这种情况)
        // 获取所有带参数的路径 (含有 {)
        $dynamicPermissions = $this->permissionModel
            ->where('api_path', 'like', '%{%')
            ->where('http_method', strtoupper($httpMethod))
            ->get();

        foreach ($dynamicPermissions as $perm) {
            // 将 {id} 转换为正则 [^/]+
            $pattern = preg_replace('/\{[^}]+\}/', '[^/]+', $perm->api_path);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $apiPath)) {
                return $perm;
            }
        }

        return null;
    }

    /**
     * 获取用户所有角色ID
     */
    protected function getUserAllRoleIds(int $userId): array
    {
        // 直接关联的角色
        $roleIds = DB::table('sys_admin_role')
            ->where('admin_id', $userId)
            ->pluck('role_id')
            ->toArray();

        return $roleIds;
    }
}
