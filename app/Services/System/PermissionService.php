<?php
declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SysMenuPermissionModel;
use App\Models\System\SysPermissionDictModel;
use App\Models\System\SysAdminModel;
use App\Models\System\SysRoleModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 权限字典服务层 - Laravel版本
 * 
 * 功能：
 * 1. 权限字典CRUD管理
 * 2. 用户权限验证（通过 部门/角色/菜单 层层关联）
 * 3. 权限缓存管理
 */
class PermissionService
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel,
        protected SysMenuPermissionModel $menuPermissionModel,
    ) {}

    /**
     * 获取权限字典树状列表
     */
    public function getTreeList(array $data = []): array
    {
        $whereConditions = $this->permissionModel->parseWhere($data);
        $orderField = $data['sort_field'] ?? 'route_priority';
        $orderDirection = $data['sort_order'] ?? 'desc';

        // 获取所有权限数据，with预加载在最前面
        $permissions = $this->permissionModel
            ->with(['creator', 'updater'])
            ->where($whereConditions)
            ->orderBy($orderField, $orderDirection)
            ->orderBy('id', 'asc')
            ->get();

        return $this->permissionModel->buildTree($permissions->toArray());
    }

    /**
     * 根据ID获取权限详情
     */
    public function getInfo($id): array
    {
        $id ?: paramError('权限ID不能为空');
        // with预加载在最前面，包含关联信息
        $permission = $this->permissionModel
            ->with(['creator', 'updater', 'parent', 'children'])
            ->find($id);

        $permission ?: paramError('权限不存在');

        return $permission->toArray();
    }

    /**
     * 批量创建权限字典 - 优化版：1次查询检查唯一性
     */
    public function batchCreate(array $data): int
    {
        empty($data) && paramError('权限数据不能为空');

        DB::beginTransaction();
        
        try {
            // 一次性查询所有已存在的权限标识
            $newPermCodes = array_column($data, 'perm_code');
            $existingPermCodes = $this->permissionModel
                ->whereIn('perm_code', $newPermCodes)
                ->pluck('perm_code')
                ->toArray();

            $createdCount = 0;
            
            foreach ($data as $item) {
                // 在内存中检查权限标识唯一性
                if (in_array($item['perm_code'], $existingPermCodes)) {
                    paramError("权限标识 {$item['perm_code']} 已存在");
                }

                // 数据处理
                $item['parent_id'] = $item['parent_id'] ?? 0;
                $item['http_method'] = strtoupper($item['http_method']);
                $item['is_public'] = $item['is_public'] ?? 0;
                $item['rate_limit'] = $item['rate_limit'] ?? 0;
                $item['current_requests'] = 0;
                $item['window_start_time'] = null;
                $item['route_priority'] = $item['route_priority'] ?? 0;
                $item['remark'] = $item['remark'] ?? '';
                $item['status'] = $item['status'] ?? 1;

                // 创建权限
                $this->permissionModel->create($item);
                $createdCount++;
            }

            DB::commit();
            return $createdCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 批量更新权限字典
     */
    public function batchUpdate(array $data): int
    {
        empty($data) && paramError('权限数据不能为空');

        DB::beginTransaction();
        
        try {
            $updatedCount = 0;
            
            foreach ($data as $item) {
                empty($item['id']) && paramError('权限ID不能为空');

                $permission = $this->permissionModel->find($item['id']);
                $permission ?: paramError("权限ID {$item['id']} 不存在");

                // 如果更新权限标识，检查唯一性
                if (!empty($item['perm_code']) && $item['perm_code'] !== $permission->perm_code) {
                    !$this->permissionModel->isFieldUnique(['perm_code' => $item['perm_code']], $item['id']) 
                        && paramError("权限标识 {$item['perm_code']} 已存在");
                }
                if (isset($item['http_method'])) {
                    $item['http_method'] = strtoupper($item['http_method']);
                }
                $permission->update($item);
                $updatedCount++;
            }

            DB::commit();
            return $updatedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 批量删除权限字典 - 级联删除所有子权限
     */
    public function batchDelete(array $data): int
    {
        $ids = $data['ids'] ?: paramError('请选择要删除的权限');

        DB::beginTransaction();
        
        try {
            $deletedCount = 0;

            foreach ($ids as $id) {
                // 检查权限是否存在
                $permission = $this->permissionModel->find($id);
                $permission ?: paramError("权限ID {$id} 不存在");
                
                // 递归获取权限及其所有子权限ID
                $permissionIds = $this->getPermissionAndChildrenIds($id);

                // 删除菜单权限关联
                $this->menuPermissionModel->whereIn('permission_id', $permissionIds)->delete();

                // 删除权限（包括子权限）
                $deleted = $this->permissionModel->whereIn('id', $permissionIds)->delete();
                $deletedCount += $deleted;
            }
            DB::commit();
            return $deletedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 获取权限及其所有子权限ID
     */
    private function getPermissionAndChildrenIds(int $permissionId): array
    {
        $ids = [$permissionId];
        $children = $this->permissionModel->where('parent_id', $permissionId)->pluck('id')->toArray();
        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getPermissionAndChildrenIds($childId));
        }
        
        return $ids;
    }

    /**
     * 检查用户是否有访问指定接口的权限
     * 
     * 查询流程：
     * 1. 先查询权限字典表，检查接口是否存在、是否启用、是否公开
     * 2. 如果接口不在权限字典中，视为公共接口，允许访问（默认开放）
     * 3. 如果接口已禁用（status=0），拒绝访问
     * 4. 如果是公开接口（is_public=1），直接返回true
     * 5. 否则查询：用户 → 角色 → 菜单 → 权限字典
     * 
     * 支持路径参数：
     * - 如果路径最后一段是数字，自动尝试用{id}替换匹配
     * - 例如：/api/woocommerce/customers/info/123 → /api/woocommerce/customers/info/{id}
     * 
     * @param int $userId 用户ID
     * @param string $apiPath API路径，如 /api/System/config
     * @param string $httpMethod HTTP方法，如 GET、POST
     * @return bool
     */
    public function checkUserPermission(int $userId, string $apiPath, string $httpMethod): bool
    {
        $permission = $this->findPermission($apiPath, strtoupper($httpMethod));

        return match(true) {
            !$permission => true,  // 不在权限字典中的接口，视为公共接口，允许访问
            $permission->status != 1 => false,  // 已禁用的接口，拒绝访问
            $permission->is_public == 1 => true,  // 公开接口，允许访问
            default => $this->checkRolePermission($userId, $permission->id)  // 需要权限验证
        };
    }

    /**
     * 查找权限（支持路径参数）
     */
    private function findPermission(string $apiPath, string $httpMethod): ?object
    {
        return $this->permissionModel
            ->where('api_path', $apiPath)
            ->where('http_method', $httpMethod)
            ->first()
            ?? (is_numeric(basename($apiPath))
                ? $this->permissionModel
                    ->where('api_path', dirname($apiPath) . '/{id}')
                    ->where('http_method', $httpMethod)
                    ->first()
                : null);
    }

    /**
     * 检查角色权限（支持直接角色 + 岗位角色）
     */
    private function checkRolePermission(int $userId, int $permissionId): bool
    {
        // 获取用户所有角色ID
        $roleIds = $this->getUserAllRoleIds($userId);
        if (empty($roleIds)) {
            return false;
        }
        // 通过角色查询权限
        return DB::table('sys_role')
            ->join('sys_role_menu', 'sys_role.id', '=', 'sys_role_menu.role_id')
            ->join('sys_menus', 'sys_role_menu.menu_id', '=', 'sys_menus.id')
            ->join('sys_menu_permission', 'sys_menus.id', '=', 'sys_menu_permission.menu_id')
            ->whereIn('sys_role.id', $roleIds)
            ->where('sys_menu_permission.permission_id', $permissionId)
            ->where('sys_role.status', 1)
            ->where('sys_menus.status', 1)
            ->exists();
    }

    /**
     * 获取用户所有角色ID（直接关联 + 岗位关联）
     */
    private function getUserAllRoleIds(int $userId): array
    {
        // 1. 直接关联的角色
        $directRoles = DB::table('sys_admin_role')
            ->where('admin_id', $userId)
            ->pluck('role_id')
            ->toArray();

        // 2. 通过岗位关联的角色
        $positionRoles = DB::table('sys_user_position')
            ->join('sys_position_role', 'sys_user_position.position_id', '=', 'sys_position_role.position_id')
            ->where('sys_user_position.user_id', $userId)
            ->pluck('sys_position_role.role_id')
            ->toArray();

        // 合并去重
        return array_values(array_unique(array_merge($directRoles, $positionRoles)));
    }

}