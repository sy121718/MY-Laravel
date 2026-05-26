<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\Permission as PermissionService;
use App\Http\Requests\PermissionRequest;
use Illuminate\Http\JsonResponse;

/**
 * 权限字典控制器 - Laravel版本
 */
class Permission extends Controller
{
    /**
     * 获取权限字典树状列表
     */
    public function getTreeList(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionService\GetTreeList::class)->handle($data);
        return $this->success($result, '获取权限字典树状列表成功');
    }

    /**
     * 权限列表 - RESTful风格
     */
    public function index(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionService\GetTreeList::class)->handle($data);
        return $this->success($result, '获取权限列表成功');
    }

    /**
     * 获取权限详情 - RESTful风格
     */
    public function show(PermissionRequest $request, int $id): JsonResponse
    {
        $result = app(PermissionService\GetInfo::class)->handle($id);
        return $this->success($result, '获取权限详情成功');
    }

    /**
     * 获取权限详情 - 兼容方法
     */
    public function getInfo(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionService\GetInfo::class)->handle($data);
        return $this->success($result, '获取权限详情成功');
    }

    /**
     * 创建权限 - RESTful风格（使用批量创建）
     */
    public function create(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        // 转为数组格式供批量创建使用
        $result = app(PermissionService\BatchCreate::class)->handle([$data]);
        return $this->success($result, "成功创建 {$result} 个权限");
    }

    /**
     * 更新权限（POST请求，ID在请求体中，使用批量更新）
     */
    public function update(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        // 转为数组格式供批量更新使用
        $result = app(PermissionService\BatchUpdate::class)->handle([$data]);
        return $this->success($result, "成功更新 {$result} 个权限");
    }

    /**
     * 批量创建权限字典
     */
    public function batchCreate(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionService\BatchCreate::class)->handle($data['data']);
        return $this->success($result, "成功创建 {$result} 个权限");
    }

    /**
     * 批量更新权限字典
     */
    public function batchUpdate(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionService\BatchUpdate::class)->handle($data['data']);
        return $this->success($result, "成功更新 {$result} 个权限");
    }

    /**
     * 批量删除权限字典
     */
    public function batchDelete(PermissionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(PermissionService\BatchDelete::class)->handle($data);
        return $this->success($result, "成功删除 {$result} 个权限");
    }

    /**
     * 获取权限选项列表
     */
    public function getOptions(PermissionRequest $request): JsonResponse
    {
        $result = app(PermissionService\GetOptions::class)->handle();
        return $this->success($result, '获取权限选项列表成功');
    }
}
