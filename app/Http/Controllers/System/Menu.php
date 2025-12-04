<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\MenuService;
use App\Http\Requests\MenuRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 菜单控制器 - Laravel版本
 */
class Menu extends Controller
{
    public function __construct(
        protected MenuService $menuService,
    ) {}

    /**
     * 获取菜单树状列表
     */
    public function getTreeList(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->menuService->getTreeList($data);
        return $this->success($result, '获取菜单树状列表成功');
    }

    /**
     * 获取菜单详情
     */
    public function show(Request $request, int $id): JsonResponse
    {   
        $result = $this->menuService->getInfo($id);
        return $this->success($result, '获取菜单详情成功');
    }


    /**
     * 创建菜单
     */
    public function create(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->menuService->create($data);
        return $this->success($result, '创建菜单成功');
    }

    /**
     * 更新菜单（POST请求，ID在请求体中）
     */
    public function update(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $permissionIds = $data['permission_ids'] ?? [];
        $result = $this->menuService->update($data['id'], $data, $permissionIds);
        return $this->success($result, '更新菜单成功');
    }

    /**
     * 批量删除菜单
     */
    public function batchDelete(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->menuService->batchDelete($data);
        return $this->success($result, "成功删除 {$result} 个菜单");
    }

    /**
     * 删除菜单权限关联
     */
    public function removePermission(MenuRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->menuService->removePermission($data['menu_id'], $data['permission_id']);
        return $this->success($result, '删除菜单权限关联成功');
    }

}
