<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Models\Menu\SysMenusModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 获取管理员菜单
 *
 * 根据管理员的角色获取可访问的菜单列表
 * 超级管理员可访问所有菜单
 *
 * @package App\Service\Admin\Manage
 */
class GetMenu
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysMenusModel $menusModel
    ) {}

    /**
     * 获取当前管理员的菜单配置
     *
     * @param array $data 参数（当前未使用，保留以便扩展）
     * @return array 树形结构的菜单列表
     */
    public function handle(array $data): array
    {
        $admin = JWTAuth::parseToken()->authenticate();
        !$admin && paramError('未认证', 401);

        // 加载管理员的角色
        $admin->load('roles');

        // 超级管理员获取所有菜单
        if ($admin->is_admin === 1) {
            $menus = $this->menusModel
                ->where('status', 1)
                ->orderBy('sort_order', 'asc')
                ->get()
                ->toArray();
        } else {
            // 普通管理员基于角色获取菜单
            $roleIds = $admin->roles->pluck('id')->toArray();
            empty($roleIds) && paramError('未分配角色', 403);

            // 通过角色获取菜单
            $menus = $this->menusModel
                ->whereHas('roles', function($query) use ($roleIds) {
                    $query->whereIn('sys_role.id', $roleIds);
                })
                ->where('status', 1)
                ->orderBy('sort_order', 'asc')
                ->get()
                ->toArray();
        }

        // 构建树形结构
        return $this->buildMenuTree($menus);
    }

    /**
     * 构建菜单树形结构
     * @param array $menus 扁平菜单数组
     * @param int $parentId 父菜单ID
     * @return array 树形菜单
     */
    protected function buildMenuTree(array $menus, int $parentId = 0): array
    {
        $tree = [];

        foreach ($menus as $menu) {
            if ($menu['parent_id'] == $parentId) {
                $children = $this->buildMenuTree($menus, $menu['id']);
                if (!empty($children)) {
                    $menu['children'] = $children;
                }
                $tree[] = $menu;
            }
        }

        return $tree;
    }
}
