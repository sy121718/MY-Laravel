<?php

namespace App\Http\Middleware;

use App\Models\Admin\SysAdminSessionsModel;
use App\Models\Log\SysLoginLogModel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class JwtAuthMiddleware
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel,
        protected SysLoginLogModel $loginLogModel,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $token = $this->getTokenFromRequest($request);
            if (!$token) {
                return $this->unauthorized('Token未提供', 'TOKEN_MISSING');
            }

            $authGuard = auth('admin');
            $user = $authGuard->setToken($token)->authenticate();
            if (!$user) {
                return $this->unauthorized('用户不存在', 'USER_NOT_FOUND');
            }

            $session = $this->sessionModel
                ->where('jwt_token', $token)
                ->where('admin_id', $user->id)
                ->first();

            if (!$session) {
                return $this->unauthorized('会话不存在，请重新登录', 'SESSION_NOT_FOUND');
            }

            if ($session->status != 1) {
                return $this->unauthorized('会话已失效，请重新登录', 'SESSION_INACTIVE');
            }

            $currentTime = time() * 1000;
            if ($session->expires_at <= $currentTime) {
                return $this->handleSessionExpired($request, $user, $session);
            }

            if ($user->status != 1) {
                $statusMsg = $user->status == 2 ? '账号已被禁用' : '账号已被封禁';
                return $this->unauthorized($statusMsg, 'USER_STATUS_INVALID');
            }

            $this->sessionModel->where('id', $session->id)
                ->update(['last_active_time' => $currentTime]);

            $request->attributes->set('auth_user', $user);
            $request->attributes->set('auth_session', $session);

            $response = $next($request);

            return $this->maybeRefreshToken($response, $authGuard, $token, $session);

        } catch (TokenExpiredException) {
            return $this->handleTokenExpired($request, $token ?? '');
        } catch (TokenInvalidException) {
            return $this->unauthorized('Token无效', 'TOKEN_INVALID');
        } catch (JWTException) {
            return $this->unauthorized('Token解析失败', 'TOKEN_ERROR');
        } catch (\Exception) {
            return $this->unauthorized('认证失败', 'AUTH_ERROR');
        }
    }

    /**
     * 滑动过期：token 剩余时间 < REFRESH_WINDOW 时自动签发新 token
     * tymon/jwt-auth 的 TTL 单位是分钟
     */
    private function maybeRefreshToken(
        Response $response,
        $authGuard,
        string $oldToken,
        $session,
    ): Response {
        $refreshWindow = (int) env('JWT_REFRESH_WINDOW', 30);
        $payload = $authGuard->setToken($oldToken)->payload();
        $exp = $payload->get('exp');
        $remainingMinutes = ($exp - time()) / 60;

        if ($remainingMinutes >= $refreshWindow || $remainingMinutes <= 0) {
            return $response;
        }

        try {
            $newToken = $authGuard->refresh();

            $ttlMinutes = (int) config('jwt.ttl', 120);
            $expiresAt = now()->addMinutes($ttlMinutes);

            $this->sessionModel->where('id', $session->id)->update([
                'jwt_token' => $newToken,
                'expires_time' => $expiresAt->format('Y-m-d H:i:s.v'),
            ]);

            $response->headers->set('New-Token', $newToken);
            $response->headers->set('New-Token-Expires-In', (string) ($ttlMinutes * 60));
            $response->headers->set('Access-Control-Expose-Headers', 'New-Token, New-Token-Expires-In');
        } catch (\Throwable) {
            // 续期失败不影响正常响应
        }

        return $response;
    }

    private function getTokenFromRequest(Request $request): ?string
    {
        $authHeader = $request->header('Authorization');
        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            return substr($authHeader, 7);
        }

        $token = $request->input('token');
        if ($token) {
            return $token;
        }

        return $request->cookie('jwt_token');
    }

    private function handleTokenExpired(Request $request, string $token): Response
    {
        try {
            $payload = auth('admin')->setToken($token)->getPayload();
            $userId = $payload->get('sub');

            if ($userId) {
                $session = $this->sessionModel
                    ->where('jwt_token', $token)
                    ->where('admin_id', $userId)
                    ->first();

                if ($session) {
                    $this->loginLogModel->create([
                        'user_id' => $userId,
                        'username' => $session->admin->username ?? 'unknown',
                        'ip_address' => $request->ip(),
                        'location' => '',
                        'user_agent' => $request->userAgent(),
                        'device_type' => $this->getDeviceType($request->userAgent() ?? ''),
                        'login_time' => time() * 1000,
                        'status' => 0,
                        'msg' => 'Token已过期',
                        'session_id' => $session->id,
                    ]);

                    $session->update([
                        'status' => 0,
                        'last_active_time' => time() * 1000,
                    ]);
                }
            }
        } catch (\Exception) {
        }

        return $this->unauthorized('Token已过期', 'TOKEN_EXPIRED');
    }

    private function handleSessionExpired(Request $request, $user, $session): Response
    {
        try {
            $this->loginLogModel->create([
                'user_id' => $user->id,
                'username' => $user->username,
                'ip_address' => $request->ip(),
                'location' => '',
                'user_agent' => $request->userAgent(),
                'device_type' => $this->getDeviceType($request->userAgent() ?? ''),
                'login_time' => time() * 1000,
                'status' => 0,
                'msg' => '会话已过期',
                'session_id' => $session->id,
            ]);

            $session->update([
                'status' => 0,
                'last_active_time' => time() * 1000,
            ]);
        } catch (\Exception) {
        }

        return $this->unauthorized('会话已过期，请重新登录', 'SESSION_EXPIRED');
    }

    private function getDeviceType(string $userAgent): string
    {
        $ua = strtolower($userAgent);
        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }
        if (str_contains($ua, 'tablet') || str_contains($ua, 'ipad')) {
            return 'tablet';
        }
        return 'desktop';
    }

    private function unauthorized(string $message, string $code = 'UNAUTHORIZED'): Response
    {
        return response()->json([
            'success' => false,
            'code' => 401,
            'message' => $message,
            'error_code' => $code,
            'data' => null,
        ], 401);
    }
}
