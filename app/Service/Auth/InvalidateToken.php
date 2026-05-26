<?php
declare(strict_types=1);

namespace App\Service\Auth;

use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

/**
 * 使 JWT Token 失效（登出）
 */
class InvalidateToken
{
    public function handle(): array
    {
        try {
            auth('admin')->logout();

            return ['message' => '退出登录成功'];

        } catch (TokenExpiredException $e) {
            return ['message' => '登录已过期'];
        } catch (TokenInvalidException $e) {
            return ['message' => '无效的登录状态'];
        } catch (\Exception $e) {
            paramError('退出登录失败：' . $e->getMessage());
        }
    }
}
