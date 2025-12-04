<?php
namespace App\Http\Controllers\Ops;

use App\Http\Controllers\Controller;
use App\Services\Ops\LogService;
use App\Http\Requests\LogRequest;
use Illuminate\Http\JsonResponse;

/**
 * 日志管理控制器
 * 统一处理所有日志查询接口（除邮件相关日志）
 * 遵循Laravel规范：验证器→业务层→统一响应
 */
class Log extends Controller
{
    public function __construct(
        protected LogService $logService,
    ) {}

    // ==================== 系统登录日志 ====================

    /**
     * 获取系统登录日志列表
     */
    public function getLoginLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->getLoginLogList($data);
        return $this->success($result, '获取登录日志列表成功');
    }

    // ==================== 登录尝试日志 ====================

    /**
     * 获取登录尝试日志列表
     */
    public function getLoginAttemptLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->getLoginAttemptLogList($data);
        return $this->success($result, '获取登录尝试日志列表成功');
    }

    // ==================== 系统操作日志 ====================

    /**
     * 获取系统操作日志列表
     */
    public function getOperationLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->getOperationLogList($data);
        return $this->success($result, '获取操作日志列表成功');
    }

    // ==================== 敏感操作日志 ====================

    /**
     * 获取敏感操作日志列表
     */
    public function getSensitiveLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->getSensitiveLogList($data);
        return $this->success($result, '获取敏感操作日志列表成功');
    }

    // ==================== 密码重置日志 ====================

    /**
     * 获取密码重置日志列表
     */
    public function getPasswordResetLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->getPasswordResetLogList($data);
        return $this->success($result, '获取密码重置日志列表成功');
    }

    // ==================== 用户安全日志 ====================

    /**
     * 获取用户安全日志列表
     */
    public function getUserSecurityLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->getUserSecurityLogList($data);
        return $this->success($result, '获取用户安全日志列表成功');
    }

    // ==================== 日志统计分析 ====================

    /**
     * 获取日志统计数据
     */
    public function getLogStatistics(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->getLogStatistics($data);
        return $this->success($result, '获取日志统计数据成功');
    }

    // ==================== 日志清理 ====================

    /**
     * 清理过期日志
     * 需要超级管理员权限
     */
    public function cleanExpiredLogs(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->logService->cleanExpiredLogs($data);
        return $this->success(['cleaned_count' => $result], '清理过期日志成功');
    }
}
