<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\DepartmentService;
use App\Http\Requests\DepartmentRequest;
use Illuminate\Http\JsonResponse;

/**
 * 部门控制器 - PHP8+ 现代化版本
 */
class Department extends Controller
{
    public function __construct(
        protected DepartmentService $departmentService,
    ) {}

    /**
     * 部门列表 - RESTful风格
     */
    public function index(DepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->departmentService->getTreeList($data);
        return $this->success($result, '获取部门列表成功');
    }

    /**
     * 获取部门树状列表
     */
    public function getTreeList(DepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->departmentService->getTreeList($data);
        return $this->success($result, '获取部门树状列表成功');
    }

    /**
     * 获取部门详情 - RESTful风格
     */
    public function show(DepartmentRequest $request, int $id): JsonResponse
    {
        $result = $this->departmentService->getInfo($id);
        return $this->success($result, '获取部门详情成功');
    }

    /**
     * 获取部门详情（兼容方法）
     */
    public function getInfo(DepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->departmentService->getInfo($data['id']);
        return $this->success($result, '获取部门详情成功');
    }

    /**
     * 创建部门
     */
    public function create(DepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->departmentService->create($data);
        return $this->success($result, '创建部门成功');
    }

    /**
     * 更新部门（POST请求，ID在请求体中）
     */
    public function update(DepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->departmentService->update($data['id'], $data);
        return $this->success($result, '更新部门成功');
    }

    /**
     * 批量删除部门
     */
    public function batchDelete(DepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->departmentService->batchDelete($data);
        return $this->success($result, '批量删除部门成功');
    }

    /**
     * 获取部门选项列表
     */
    public function getOptions(DepartmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->departmentService->getOptions($data);
        return $this->success($result, '获取部门选项成功');
    }
}
