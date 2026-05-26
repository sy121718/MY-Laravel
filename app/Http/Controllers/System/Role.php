<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\Role as RoleService;
use App\Http\Requests\RoleRequest;
use Illuminate\Http\JsonResponse;

/**
 * 角色控制器 - Laravel版本
 */
class Role extends Controller
{
    /**
     * 获取角色列表
     */
    public function index(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\GetList::class)->handle($data);
        return $this->success($result, '获取角色列表成功');
    }

    /**
     * 获取全部角色
     */
    public function allRoles(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\AllRoles::class)->handle($data);
        return $this->success($result, '获取全部角色成功');
    }

    /**
     * 获取角色详情
     */
    public function show(RoleRequest $request, int $id): JsonResponse
    {
        $result = app(RoleService\GetInfo::class)->handle($id);
        return $this->success($result, '获取角色详情成功');
    }

    /**
     * 创建角色
     */
    public function create(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\Create::class)->handle($data);
        return $this->success($result, '创建角色成功');
    }

    /**
     * 更新角色（POST请求，ID在请求体中）
     */
    public function update(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $menuIds = $data['menu_ids'] ?? [];
        $result = app(RoleService\Update::class)->handle((int)$data['id'], $data, $menuIds);
        return $this->success($result, '更新角色成功');
    }

    /**
     * 批量删除角色
     */
    public function batchDelete(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\BatchDelete::class)->handle($data);
        return $this->success($result, "成功删除 {$result} 个角色");
    }

    /**
     * 为角色分配菜单
     */
    public function assignMenus(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\AssignMenus::class)->handle($data['role_id'], $data['menu_ids'] ?? []);
        return $this->success($result, '分配菜单成功');
    }

    /**
     * 删除角色菜单关联
     */
    public function removeMenu(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\RemoveMenu::class)->handle($data['role_id'], $data['menu_id']);
        return $this->success($result, '删除角色菜单关联成功');
    }

    /**
     * 获取角色选项列表
     */
    public function getOptions(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\GetOptions::class)->handle($data);
        return $this->success($result, '获取角色选项列表成功');
    }

    /**
     * 分配角色给管理员
     */
    public function assignRolesToAdmin(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\AssignRolesToAdmin::class)->handle($data);
        return $this->success($result, '分配角色成功');
    }

    /**
     * 移除管理员的指定角色
     */
    public function removeRoleFromAdmin(RoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(RoleService\RemoveRoleFromAdmin::class)->handle($data);
        return $this->success($result, '移除角色成功');
    }
}
