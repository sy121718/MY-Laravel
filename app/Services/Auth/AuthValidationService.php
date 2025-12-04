<?php

namespace App\Services\Auth;

use Illuminate\Http\JsonResponse;

/**
 * 认证验证服务
 * 基于Laravel标准auth()方法
 */
class AuthValidationService
{

    /**
     * 检查是否为超级管理员
     * 使用Laravel标准auth()方法
     */
    public function isSuperAdmin(): bool
    {
        try {
            $user = auth('admin')->user();
            return $user && $user->is_admin === 1;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 获取当前登录用户ID
     * 使用Laravel标准auth()方法
     */
    public function getUserID(): int
    {
        $userId = auth('admin')->id();
        
        if (!$userId) {
            paramError('用户未登录或会话已过期');
        }

        return $userId;
    }

    /**
     * 获取当前登录用户信息
     * 使用Laravel标准auth()方法
     */
    public function getUser()
    {
        $user = auth('admin')->user();
        
        if (!$user) {
            paramError('用户未登录或会话已过期');
        }

        return $user;
    }

    /**
     * 检查用户是否在线（已登录）
     * 使用Laravel标准auth()方法
     */
    public function isUserOnline(): bool
    {
        return auth('admin')->check();
    }




    /**
     * 返回会话异常的JSON响应
     */
    public function sessionExpiredResponse(string $message = '会话已过期，请重新登录'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code' => 403,
            'message' => $message,
            'error_code' => 'SESSION_EXPIRED',
            'data' => null
        ], 403);
    }

}
