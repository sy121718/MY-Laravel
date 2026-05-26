<?php
declare(strict_types=1);

namespace App\Service\Auth;

use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 验证 JWT Token
 */
class CheckToken
{
    public function handle(?string $token = null): array
    {
        try {
            $token && JWTAuth::setToken($token);

            $admin = JWTAuth::parseToken()->authenticate();
            !$admin && paramError('用户不存在');

            return [
                'valid' => true,
                'admin' => $admin->only(['id', 'username', 'nickname', 'email', 'mobile', 'avatar', 'status']),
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
