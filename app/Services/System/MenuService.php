<?php
declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SysMenusModel;
use App\Models\System\SysMenuPermissionModel;
use App\Models\System\SysPermissionDictModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 菜单管理服务层 - Laravel版本
 */
class MenuService
{
    public function __construct(
        protected SysMenusModel $menuModel,
        protected SysMenuPermissionModel $menuPermissionModel,
    ) {}

    /**
     * 获取菜单树状列表（用于后台管理）
     *
     * 注意：此方法用于菜单管理界面，返回所有菜单（包括公共和非公共）
     * 前端获取用户菜单请使用 AdminService::menu() 方法
     */
    public function getTreeList(array $data = []): array
    {
       \Illuminate\Support\Facades\Log::info('dd');
        $whereConditions = $this->menuModel->parseWhere($data);
        $orderConditions = $this->menuModel->parseOrder($data);
        $searchKeyword = $data['search'] ?? null;

        // 获取所有菜单数据（包括 is_public 和 is_hidden 字段）
        $menus = $this->menuModel
            ->with(['creator', 'permissions'])
            ->where($whereConditions)
            ->when($searchKeyword, function($query) use ($searchKeyword) {
                $query->whereMultiLike($searchKeyword);
            })
            ->orderBy($orderConditions['field'] ?? 'sort_order', $orderConditions['direction'] ?? 'asc')
            ->get();

        // 构建树状结构（自动识别根节点）
        return $this->menuModel->buildTree($menus->toArray());
    }

    /**
     * 根据ID获取菜单详情
     */
    public function getInfo($idOrData): array
    {
        $menu = $this->menuModel
            ->with(['creator', 'updater', 'permissions'])
            ->find($idOrData);

        !$menu && paramError('菜单不存在');

        return $menu->toArray();
    }

    /**
     * 创建菜单
     */
    public function create(array $data): array
    {
        !$this->menuModel->isFieldUnique(['menu_code' => $data['menu_code']])
            && paramError("菜单标识码 {$data['menu_code']} 已存在");
        $parentId = $data['parent_id'] ?? 0;
        if ($parentId > 0) {
            $this->menuModel->where('id', $parentId)->exists() || paramError("父级菜单ID {$parentId} 不存在");
        }

        $permissionIds = $this->extractPermissionIds($data);
        DB::beginTransaction();
        try {
            $menu = $this->menuModel->create($data);
            if (!empty($permissionIds)) {
                $menu->permissions()->sync($permissionIds);
            }
            DB::commit();
            $menu->load(['permissions']);
            return $menu->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 更新菜单
     */
    public function update(int $id, array $data, array $permissionIds = []): array
    {
        empty($data) && paramError('更新数据不能为空');
        $menu = $this->menuModel->find($id);
        $menu ?: paramError("菜单ID ={$id}的菜单 不存在");
        if (!empty($data['menu_code']) && $data['menu_code'] !== $menu->menu_code) {
            !$this->menuModel->isFieldUnique(['menu_code' => $data['menu_code']], $id)
                && paramError("菜单标识码 {$data['menu_code']} 已存在");
        }
        if (isset($data['parent_id'])) {
            $data['parent_id'] == $id && paramError('不能将自己设为父菜单');
            if ($data['parent_id'] > 0) {
                $this->menuModel->where('id', $data['parent_id'])->exists() || paramError("父级菜单ID {$data['parent_id']} 不存在");
            }
        }

        DB::beginTransaction();
        try {
            $menu->update($data);

            if (!empty($permissionIds)) {
                $menu->permissions()->sync($permissionIds);
            }

            DB::commit();
            $menu->load(['permissions']);
            return $menu->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 批量删除菜单
     * - 如果是目录(type='directory')：删除目录，子菜单的 parent_id 改为 0（变为顶级菜单）
     * - 如果是菜单(type='menu')：级联删除该菜单及其所有子菜单
     */
    public function batchDelete(array $data): int
    {
        $ids = $data['ids'] ?: paramError('请选择要删除的菜单');
        DB::beginTransaction();
        try {
            $deletedCount = 0;
            foreach ($ids as $id) {
                // 检查菜单是否存在
                $menu = $this->menuModel->find($id);
                $menu ?: paramError("菜单ID {$id} 不存在");

                // 根据类型采用不同的删除策略
                if ($menu->type === 'directory') {
                    // 目录：将子菜单的 parent_id 改为 0
                    $this->menuModel->where('parent_id', $id)->update(['parent_id' => 0]);
                    
                    // 删除目录的权限关联
                    $this->menuPermissionModel->where('menu_id', $id)->delete();
                    
                    // 删除目录本身
                    $deleted = $this->menuModel->where('id', $id)->delete();
                    $deletedCount += $deleted;
                    
                } else {
                    // 菜单：级联删除该菜单及其所有子菜单
                    $menuIds = $this->getMenuAndChildrenIds($id);
                    
                    // 删除菜单权限关联
                    $this->menuPermissionModel->whereIn('menu_id', $menuIds)->delete();
                    
                    // 删除菜单（包括子菜单）
                    $deleted = $this->menuModel->whereIn('id', $menuIds)->delete();
                    $deletedCount += $deleted;
                }
            }
            DB::commit();
            return $deletedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 删除菜单权限关联
     */
    public function removePermission(int $menuId, int $permissionId): bool
    {
        $relation = $this->menuPermissionModel
            ->where('menu_id', $menuId)
            ->where('permission_id', $permissionId)
            ->first();
        $relation ?: paramError('菜单权限关联不存在');
        return $relation->delete();
    }

    // ==================== 数据处理方法 ====================

    /**
     * 获取菜单及其所有子菜单ID
     */
    private function getMenuAndChildrenIds(int $menuId): array
    {
        $ids = [$menuId];
        $children = $this->menuModel->where('parent_id', $menuId)->pluck('id')->toArray();

        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getMenuAndChildrenIds($childId));
        }

        return $ids;
    }

    /**
     * 提取并移除权限ID
     */
    private function extractPermissionIds(array &$data): array
    {
        $permissionIds = $data['permission_ids'] ?? [];
        unset($data['permission_ids']);
        return $permissionIds;
    }

}
