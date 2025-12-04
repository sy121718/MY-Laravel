<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\PositionService;
use App\Http\Requests\PositionRequest;
use Illuminate\Http\JsonResponse;

/**
 * 岗位控制器 - Laravel版本
 */
class Position extends Controller
{
    public function __construct(
        protected PositionService $positionService,
    ) {}
    
    /**
     * 获取岗位列表
     */
    public function getList(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->getList($data);
        return $this->success($result, '获取岗位列表成功');
    }
    

    
    /**
     * 获取岗位详情 - RESTful风格
     */
    public function show(PositionRequest $request, int $id): JsonResponse
    {
        $result = $this->positionService->getInfo($id);
        return $this->success($result, '获取岗位详情成功');
    }

    /**
     * 获取岗位详情 - 兼容方法
     */
    public function getInfo(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->getInfo($data);
        return $this->success($result, '获取岗位详情成功');
    }
    
    /**
     * 创建岗位
     */
    public function create(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->create($data);
        return $this->success($result, '创建岗位成功');
    }
    
    /**
     * 更新岗位（POST请求，ID在请求体中）
     */
    public function update(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->update($data['id'], $data);
        return $this->success($result, '更新岗位成功');
    }
    
    /**
     * 批量删除岗位
     */
    public function batchDelete(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->batchDelete($data);
        return $this->success($result, "成功删除 {$result} 个岗位");
    }
    
    /**
     * 获取岗位选项列表
     */
    public function getOptions(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->getOptions($data);
        return $this->success($result, '获取岗位选项列表成功');
    }
    
    /**
     * 根据部门ID获取岗位列表
     */
    public function getPositionsByDept(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->getPositionsByDept($data);
        return $this->success($result, '获取部门岗位列表成功');
    }

    /**
     * 分配岗位给管理员
     */
    public function assignPositionsToAdmin(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->assignPositionsToAdmin($data);
        return $this->success($result, '分配岗位成功');
    }

    /**
     * 移除管理员的指定岗位
     */
    public function removePositionFromAdmin(PositionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->positionService->removePositionFromAdmin($data);
        return $this->success($result, '移除岗位成功');
    }
}
