<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\System\SessionService;
use App\Http\Requests\SessionRequest;
use Illuminate\Http\JsonResponse;

/**
 * 会话管理控制器 - Laravel版本
 */
class Session extends Controller
{
    public function __construct(
        protected SessionService $sessionService,
    ) {}
    
    /**
     * 会话列表 - RESTful风格
     */
    public function index(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->sessionService->getList($data);
        return $this->success($result, '获取会话列表成功');
    }
    
    /**
     * 获取会话详情 - RESTful风格
     */
    public function show(SessionRequest $request, int $id): JsonResponse
    {
        $result = $this->sessionService->getInfo($id);
        return $this->success($result, '获取会话详情成功');
    }
    
    /**
     * 强制下线会话
     */
    public function kickout(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->sessionService->kickout($data);
        return $this->success($result, '强制下线成功');
    }
    
    /**
     * 批量强制下线会话
     */
    public function batchKickout(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->sessionService->batchKickout($data);
        return $this->success($result, "成功强制下线 {$result} 个会话");
    }
    
    /**
     * 获取会话统计信息
     */
    public function statistics(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->sessionService->getStatistics($data);
        return $this->success($result, '获取会话统计成功');
    }
    
    /**
     * 清理过期会话
     */
    public function clean(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->sessionService->cleanExpired($data);
        return $this->success($result, "成功清理 {$result} 个过期会话");
    }
    
    /**
     * 获取管理员活跃会话
     */
    public function getAdminSessions(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->sessionService->getAdminSessions($data);
        return $this->success($result, '获取管理员会话成功');
    }
}
