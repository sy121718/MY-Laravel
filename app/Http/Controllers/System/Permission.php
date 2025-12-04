<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\PermissionService;
use App\Http\Requests\PermissionRequest;
use Illuminate\Http\JsonResponse;

/**
 * 权限字典控制器 - Laravel版本
 */
class Permission extends Controller
{
    public function __construct(
        protected PermissionService $permissionService,
    ) {}

    /**
     * 获取权限字典树状列表
     */
    public function getTreeList(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->permissionService->getTreeList($data);
        return $this->success($result, '获取权限字典树状列表成功');
    }

    /**
     * 权限列表 - RESfile风格-没咋用
     */
    public function index(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->permissionService->getTreeList($data);
        return $this->success($result, '获取权限列表成功');
    }

    /**
     * 获取权限详情 - RESTful风格
     */
    public function show(PermissionRequest $request, int $id): JsonResponse
    {
        $result = $this->permissionService->getInfo($id);
        return $this->success($result, '获取权限详情成功');
    }

    /**
     * 获取权限详情 - 兼容方法
     */
    public function getInfo(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->permissionService->getInfo($data);
        return $this->success($result, '获取权限详情成功');
    }

    /**
     * 创建权限 - RESTful风格（使用批量创建）
     */
    public function create(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        // 转为数组格式供批量创建使用
        $result = $this->permissionService->batchCreate([$data]);
        return $this->success($result, "成功创建 {$result} 个权限");
    }

    /**
     * 更新权限（POST请求，ID在请求体中，使用批量更新）
     */
    public function update(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        // 转为数组格式供批量更新使用
        $result = $this->permissionService->batchUpdate([$data]);
        return $this->success($result, "成功更新 {$result} 个权限");
    }

    /**
     * 批量创建权限字典
     */
    public function batchCreate(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->permissionService->batchCreate($data['data']);
        return $this->success($result, "成功创建 {$result} 个权限");
    }

    /**
     * 批量更新权限字典
     */
    public function batchUpdate(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->permissionService->batchUpdate($data['data']);
        return $this->success($result, "成功更新 {$result} 个权限");
    }

    /**
     * 批量删除权限字典
     */
    public function batchDelete(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->permissionService->batchDelete($data);
        return $this->success($result, "成功删除 {$result} 个权限");
    }

    /**
     * 获取权限选项列表
     */
    public function getOptions(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->permissionService->getOptions();
        return $this->success($result, '获取权限选项列表成功');
    }
}
