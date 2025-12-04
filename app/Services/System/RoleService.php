<?php
declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SysAdminModel;
use App\Models\System\SysAdminRoleModel;
use App\Models\System\SysRoleMenuModel;
use App\Models\System\SysRoleModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 角色管理服务层 - Laravel版本
 */
class RoleService
{
    public function __construct(
        protected SysRoleModel $roleModel,
        protected SysRoleMenuModel $roleMenuModel,
        protected SysAdminModel $adminModel,
        protected SysAdminRoleModel $adminRoleModel,
    ) {}

    /**
     * 获取角色列表（带分页）
     */
    public function getList(array $data = []): array
    {
        $whereConditions = $this->roleModel->parseWhere($data);
        $orderConditions = $this->roleModel->parseOrder($data);
        $searchKeyword = $data['search'] ?? null;
        $limit = $data['limit'] ?? 15;
        // 获取角色数据，with预加载在最前面
        $roles = $this->roleModel
            ->with(['creator', 'menus'])
            ->where($whereConditions)
            ->when($searchKeyword, function($query) use ($searchKeyword) {
                $query->whereMultiLike($searchKeyword);
            })
            ->orderBy($orderConditions['field'] ?? 'sort_order', $orderConditions['direction'] ?? 'asc')
            ->paginate($limit);
        return $roles->toArray();
    }


    public function allRoles(array $data = []): array
    {
        return $this->roleModel->get()->pluck('role_name', 'id')->toArray();
    }

    /**
     * 根据ID获取角色详情
     */
    public function getInfo(int $id): array
    {
        // with预加载在最前面，包含关联信息
        $role = $this->roleModel
            ->with(['creator', 'updater', 'menus', 'departments', 'positions'])
            ->find($id);

        if (!$role) {
            paramError('角色不存在');
        }

        return $role->toArray();
    }

    /**
     * 创建角色
     */
    public function create(array $data): array
    {
        // 检查角色标识唯一性
        !$this->roleModel->isFieldUnique(['role_code' => $data['role_code']]) 
            && paramError("角色标识 {$data['role_code']} 已存在");

        // 提取菜单ID
        $menuIds = $data['menu_ids'] ?? [];
        unset($data['menu_ids']);

        DB::beginTransaction();
        
        try {
            // 创建角色 - BaseModel自动填充 create_by、create_time
            $role = $this->roleModel->create($data);

            // 如果有菜单ID，同步角色菜单关联
            if (!empty($menuIds)) {
                // 删除旧的关联
                $role->menus()->detach();
                
                Log::info('RoleService::create - 开始创建角色菜单关联', [
                    'role_id' => $role->id,
                    'menu_ids' => $menuIds,
                    'menu_count' => count($menuIds)
                ]);
                
                // 创建新的关联（利用BaseModel的自动填充机制）
                foreach ($menuIds as $menuId) {
                    // 记录准备插入的数据
                    $insertData = [
                        'role_id' => $role->id,
                        'menu_id' => $menuId
                    ];
                    
                    Log::info('RoleService::create - 准备插入数据', [
                        'insert_data' => $insertData,
                        'current_timestamp_ms' => time() * 1000,
                        'current_timestamp_readable' => date('Y-m-d H:i:s'),
                        'freshTimestamp_result' => $this->roleMenuModel->freshTimestamp()
                    ]);
                    
                    try {
                        $createdRecord = $this->roleMenuModel->create($insertData);
                        
                        Log::info('RoleService::create - 插入成功', [
                            'created_record' => $createdRecord->toArray(),
                            'created_record_attributes' => $createdRecord->getAttributes()
                        ]);
                        
                    } catch (\Exception $e) {
                        Log::error('RoleService::create - 插入失败', [
                            'error' => $e->getMessage(),
                            'insert_data' => $insertData,
                            'exception_trace' => $e->getTraceAsString()
                        ]);
                        throw $e;
                    }
                }
            }

            DB::commit();
            // 返回创建的角色数据
            return $role->load(['creator', 'menus'])->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 更新角色
     */
    public function update(int $id, array $data, array $menuIds = []): array
    {
        empty($data) && paramError('更新数据不能为空');

        $role = $this->roleModel->find($id);
        $role ?: paramError("角色ID {$id} 不存在");

        // 如果更新角色标识，检查唯一性
        if (!empty($data['role_code']) && $data['role_code'] !== $role->role_code) {
            !$this->roleModel->isFieldUnique(['role_code' => $data['role_code']], $id) 
                && paramError("角色标识 {$data['role_code']} 已存在");
        }

        DB::beginTransaction();
        
        try {
            // 使用模型更新 - BaseModel自动填充 update_by、update_time
            $role->update($data);

            // 如果传入了菜单ID数组，同步菜单关联
            if (!empty($menuIds)) {
                // 删除旧的关联
                $role->menus()->detach();
                
                Log::info('RoleService::update - 开始更新角色菜单关联', [
                    'role_id' => $role->id,
                    'menu_ids' => $menuIds,
                    'menu_count' => count($menuIds)
                ]);
                
                // 创建新的关联（利用BaseModel的自动填充机制）
                foreach ($menuIds as $menuId) {
                    // 记录准备插入的数据
                    $insertData = [
                        'role_id' => $role->id,
                        'menu_id' => $menuId
                    ];
                    
                    Log::info('RoleService::update - 准备插入数据', [
                        'insert_data' => $insertData,
                        'current_timestamp_ms' => time() * 1000,
                        'current_timestamp_readable' => date('Y-m-d H:i:s'),
                        'freshTimestamp_result' => $this->roleMenuModel->freshTimestamp()
                    ]);
                    
                    try {
                        $createdRecord = $this->roleMenuModel->create($insertData);
                        
                        Log::info('RoleService::update - 插入成功', [
                            'created_record' => $createdRecord->toArray(),
                            'created_record_attributes' => $createdRecord->getAttributes()
                        ]);
                        
                    } catch (\Exception $e) {
                        Log::error('RoleService::update - 插入失败', [
                            'error' => $e->getMessage(),
                            'insert_data' => $insertData,
                            'exception_trace' => $e->getTraceAsString()
                        ]);
                        throw $e;
                    }
                }
            }

            DB::commit();

            // 重新获取更新后的角色数据
            $updatedRole = $this->roleModel
                ->with(['menus'])
                ->find($id);

            return $updatedRole->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 批量删除角色
     */
    public function batchDelete(array $data): int
    {
        $ids = $data['ids'] ?? [];
        empty($ids) && paramError('请选择要删除的角色');

        DB::beginTransaction();
        
        try {
            $deletedCount = 0;

            foreach ($ids as $id) {
                // 检查角色是否存在
                $role = $this->roleModel->find($id);
                $role ?: paramError("角色ID {$id} 不存在");

                // 检查是否有关联的管理员
                $adminCount = $this->adminRoleModel->where('role_id', $id)->count();
                $adminCount > 0 && paramError("角色 {$role->role_name} 存在关联的管理员，无法删除");

                // 删除角色菜单关联
                $this->roleMenuModel->where('role_id', $id)->delete();

                // 删除角色
                $role->delete();
                $deletedCount++;
            }

            DB::commit();
            return $deletedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 删除角色菜单关联
     */
    public function removeMenu(int $roleId, int $menuId): bool
    {
        $relation = $this->roleMenuModel
            ->where('role_id', $roleId)
            ->where('menu_id', $menuId)
            ->first();

        $relation ?: paramError('角色菜单关联不存在');

        return $relation->delete();
    }

    /**
     * 获取角色选项列表（简化版，用于下拉选择）
     */
    public function getOptions(array $data = []): array
    {
        // 使用BaseModel的查询解析方法
        $whereConditions = $this->roleModel->parseWhere($data);

        // 默认只查询启用状态的角色
        if (!isset($data['status'])) {
            $whereConditions[] = ['status', '=', 1];
        }

        $roles = $this->roleModel
            ->select(['id', 'role_name', 'role_code', 'role_type'])
            ->where($whereConditions)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $options = [];
        foreach ($roles as $role) {
            $options[] = [
                'value' => $role->id,
                'label' => $role->role_name,
                'code' => $role->role_code,
                'type' => $role->role_type
            ];
        }

        return $options;
    }

    /**
     * 分配角色给管理员
     */
    public function assignRolesToAdmin(array $data): bool
    {
        $adminId = $data['admin_id'] ?? null;
        $roleIds = $data['role_ids'] ?? [];

        $adminId ?: paramError('管理员ID不能为空');
        empty($roleIds) && paramError('请选择要分配的角色');

        // 检查管理员是否存在
        $this->adminModel->find($adminId) ?: paramError('管理员不存在');

        DB::beginTransaction();
        
        try {
            // 删除原有角色关联
            $this->adminRoleModel->where('admin_id', $adminId)->delete();

            // 分配新角色
            foreach ($roleIds as $roleId) {
                $this->adminRoleModel->create([
                    'admin_id' => $adminId,
                    'role_id' => $roleId
                ]);
            }

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 移除管理员的指定角色
     */
    public function removeRoleFromAdmin(array $data): bool
    {
        $adminId = $data['admin_id'] ?? null;
        $roleId = $data['role_id'] ?? null;

        $adminId ?: paramError('管理员ID不能为空');
        $roleId ?: paramError('角色ID不能为空');

        $relation = $this->adminRoleModel
            ->where([
                ['admin_id', '=', $adminId],
                ['role_id', '=', $roleId]
            ])
            ->first();

        $relation ?: paramError('角色关联不存在');

        return $relation->delete();
    }

}