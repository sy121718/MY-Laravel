<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\Menu as MenuService;
use App\Http\Requests\MenuRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 菜单控制器 - Laravel版本
 */
class Menu extends Controller
{
    /**
     * 获取菜单树状列表
     */
    public function getTreeList(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(MenuService\GetTreeList::class)->handle($data);
        return $this->success($result, '获取菜单树状列表成功');
    }

    /**
     * 获取菜单详情
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $result = app(MenuService\GetInfo::class)->handle($id);
        return $this->success($result, '获取菜单详情成功');
    }

    /**
     * 创建菜单
     */
    public function create(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(MenuService\Create::class)->handle($data);
        return $this->success($result, '创建菜单成功');
    }

    /**
     * 更新菜单（POST请求，ID在请求体中）
     */
    public function update(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $permissionIds = $data['permission_ids'] ?? [];
        $result = app(MenuService\Update::class)->handle($data['id'], $data, $permissionIds);
        return $this->success($result, '更新菜单成功');
    }

    /**
     * 批量删除菜单
     */
    public function batchDelete(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(MenuService\BatchDelete::class)->handle($data);
        return $this->success($result, "成功删除 {$result} 个菜单");
    }

    /**
     * 为菜单分配权限
     */
    public function assignPermissions(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(MenuService\AssignPermissions::class)->handle($data['menu_id'], $data['permission_ids'] ?? []);
        return $this->success($result, '分配权限成功');
    }

    /**
     * 删除菜单权限关联
     */
    public function removePermission(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(MenuService\RemovePermission::class)->handle($data['menu_id'], $data['permission_id']);
        return $this->success($result, '删除菜单权限关联成功');
    }
}
