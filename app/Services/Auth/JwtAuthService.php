<?php

namespace App\Services\Auth;

use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use App\Models\System\SysAdminModel;

/**
 * JWT认证服务类 - 只负责token的生成、验证、删除
 */
class JwtAuthService
{
    /**
     * 为用户生成JWT token
     * @param SysAdminModel $admin 管理员模型
     * @return array
     */
    public function generateToken(SysAdminModel $admin): array
    {
        $token = auth('admin')->fromUser($admin);
        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('admin')->factory()->getTTL() * 60,
        ];
    }

    /**
     * 验证token是否有效
     * @param string|null $token
     * @return array
     */
    public function checkToken(?string $token = null): array
    {
        try {
            if ($token) {
                JWTAuth::setToken($token);
            }

            $admin = JWTAuth::parseToken()->authenticate();
            
            if (!$admin) {
                throw new \Exception('用户不存在');
            }

            return [
                'valid' => true,
                'admin' => $admin->only(['id', 'username', 'nickname', 'email', 'phone', 'avatar', 'status', 'is_admin']),
                'token_info' => $this->getTokenInfo()
            ];

        } catch (TokenExpiredException $e) {
            return [
                'valid' => false,
                'message' => 'Token已过期',
                'code' => 'TOKEN_EXPIRED'
            ];
        } catch (TokenInvalidException $e) {
            return [
                'valid' => false,
                'message' => 'Token无效',
                'code' => 'TOKEN_INVALID'
            ];
        } catch (\Exception $e) {
            return [
                'valid' => false,
                'message' => $e->getMessage(),
                'code' => 'TOKEN_ERROR'
            ];
        }
    }

    /**
     * 使token失效（登出）
     * @return array
     */
    public function invalidateToken(): array
    {
        try {
            // 将当前token加入黑名单
            auth('admin')->logout();
            return [
                'message' => '退出登录成功'
            ];

        } catch (TokenExpiredException $e) {
            return ['message' => '登录已过期'];
        } catch (TokenInvalidException $e) {
            return ['message' => '无效的登录状态'];
        } catch (\Exception $e) {
            throw new \Exception('退出登录失败：' . $e->getMessage());
        }
    }

    /**
     * 获取当前登录用户信息
     * @return array
     */
    public function getCurrentAdmin(): array
    {
        $admin = auth('admin')->user();
        
        if (!$admin) {
            throw new \Exception('未找到当前登录用户');
        }

        return [
            'admin' => $admin->only(['id', 'username', 'nickname', 'email', 'phone', 'avatar', 'status', 'is_admin']),
            'token_info' => $this->getTokenInfo()
        ];
    }

    /**
     * 获取token信息
     */
    private function getTokenInfo(): array
    {
        try {
            $payload = JWTAuth::getPayload();
            return [
                'iat' => $payload->get('iat'),
                'exp' => $payload->get('exp'),
                'iss' => $payload->get('iss'),
                'sub' => $payload->get('sub'),
            ];
        } catch (\Exception $e) {
            return [];
        }
    }
}