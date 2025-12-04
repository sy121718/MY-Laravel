<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;
use App\Models\System\SysAdminSessionsModel;
use App\Models\Log\SysLoginLogModel;
use Illuminate\Support\Facades\Log;

/**
 * JWT认证中间件 - JWT + Session双重验证
 * 
 * 认证流程：
 * 1. 从请求中提取Token
 * 2. 验证JWT Token格式和有效性
 * 3. 查询Session表验证会话是否有效
 * 4. 验证用户状态
 * 5. 更新最后活跃时间
 */
class JwtAuthMiddleware
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel,
        protected SysLoginLogModel $loginLogModel
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        try {
            // 从请求中提取Token
            $token = $this->getTokenFromRequest($request);
            
            if (!$token) {
                return $this->unauthorized('Token未提供', 'TOKEN_MISSING');
            }

            // 验证JWT Token格式和有效性
            $user = auth('admin')->setToken($token)->authenticate();
            
            if (!$user) {
                return $this->unauthorized('用户不存在', 'USER_NOT_FOUND');
            }

            // 查询Session表验证会话
            $currentTime = time() * 1000; // 毫秒时间戳
            $session = $this->sessionModel
                ->where('jwt_token', $token)
                ->where('admin_id', $user->id)
                ->first();
            
            if (!$session) {
                return $this->unauthorized('会话不存在，请重新登录', 'SESSION_NOT_FOUND');
            }
            
            // 检查会话状态
            if ($session->status != 1) {
                return $this->unauthorized('会话已失效，请重新登录', 'SESSION_INACTIVE');
            }
            
            // 检查会话是否过期
            if ($session->expires_at <= $currentTime) {
                // 调用session过期处理方法，记录日志并清理session
                return $this->handleSessionExpired($request, $user, $session);
            }
            
            // 验证用户状态
            if ($user->status != 1) {
                $statusMsg = $user->status == 2 ? '账号已被禁用' : '账号已被封禁';
                return $this->unauthorized($statusMsg, 'USER_STATUS_INVALID');
            }

            // 更新最后活跃时间
            $this->sessionModel
                ->where('id', $session->id)
                ->update(['last_active_time' => $currentTime]);

            // 将用户信息和session信息存入请求属性，供后续使用
            $request->attributes->set('auth_user', $user);
            $request->attributes->set('auth_session', $session);

        } catch (TokenExpiredException $e) {
            // 调用token过期处理方法，记录日志并清理session
            return $this->handleTokenExpired($request, $token);
            
        } catch (TokenInvalidException $e) {
            return $this->unauthorized('Token无效', 'TOKEN_INVALID');
            
        } catch (JWTException $e) {
            return $this->unauthorized('Token解析失败', 'TOKEN_ERROR');
            
        } catch (\Exception $e) {
            return $this->unauthorized('认证失败：' . $e->getMessage(), 'AUTH_ERROR');
        }

        return $next($request);
    }

    /**
     * 从请求中获取token
     */
    private function getTokenFromRequest(Request $request): ?string
    {
        // 1. 从 Authorization header 获取 Bearer token
        $authHeader = $request->header('Authorization');
        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            return substr($authHeader, 7);
        }

        // 2. 从请求参数中获取 token
        $token = $request->input('token');
        if ($token) {
            return $token;
        }

        // 3. 从 Cookie 中获取 token (如果需要的话)
        $cookieToken = $request->cookie('jwt_token');
        if ($cookieToken) {
            return $cookieToken;
        }

        return null;
    }

    /**
     * 处理token过期情况
     * 记录登录日志并清理session数据
     */
    private function handleTokenExpired(Request $request, string $token): Response
    {
        try {
            // 尝试从token中获取用户信息（即使token过期，仍可能解析出用户ID）
            $payload = auth('admin')->setToken($token)->getPayload();
            $userId = $payload->get('sub');
            
            if ($userId) {
                // 查找对应的session记录
                $session = $this->sessionModel
                    ->where('jwt_token', $token)
                    ->where('admin_id', $userId)
                    ->first();
                
                if ($session) {
                    // 记录token过期日志
                    $this->loginLogModel->create([
                        'user_id' => $userId,
                        'username' => $session->admin->username ?? 'unknown',
                        'ip_address' => $request->ip(),
                        'location' => '', // 可以根据需要添加IP定位
                        'user_agent' => $request->userAgent(),
                        'device_type' => $this->getDeviceType($request->userAgent()),
                        'login_time' => time() * 1000, // 毫秒时间戳
                        'status' => 0, // 0表示失败/过期
                        'msg' => 'Token已过期',
                        'session_id' => $session->id
                    ]);
                    
                    // 清理session数据（设置状态为失效）
                    $session->update([
                        'status' => 0, // 0表示失效
                        'last_active_time' => time() * 1000
                    ]);
                    
                }
            }
        } catch (\Exception $e) {
            // 如果处理过程中出现异常，不影响主流程
        }
        
        return $this->unauthorized('Token已过期', 'TOKEN_EXPIRED');
    }
    
    /**
     * 处理session过期情况
     * 记录登录日志并清理session数据
     */
    private function handleSessionExpired(Request $request, $user, $session): Response
    {
        try {
            // 记录session过期日志
            $this->loginLogModel->create([
                'user_id' => $user->id,
                'username' => $user->username,
                'ip_address' => $request->ip(),
                'location' => '', // 可以根据需要添加IP定位
                'user_agent' => $request->userAgent(),
                'device_type' => $this->getDeviceType($request->userAgent()),
                'login_time' => time() * 1000, // 毫秒时间戳
                'status' => 0, // 0表示失败/过期
                'msg' => '会话已过期',
                'session_id' => $session->id
            ]);
            
            // 清理session数据（设置状态为失效）
            $session->update([
                'status' => 0, // 0表示失效
                'last_active_time' => time() * 1000
            ]);
            
        } catch (\Exception $e) {
            // 如果处理过程中出现异常，不影响主流程
        }
        
        return $this->unauthorized('会话已过期，请重新登录', 'SESSION_EXPIRED');
    }
    
    /**
     * 根据User-Agent判断设备类型
     */
    private function getDeviceType(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);
        
        if (strpos($userAgent, 'mobile') !== false || 
            strpos($userAgent, 'android') !== false || 
            strpos($userAgent, 'iphone') !== false) {
            return 'mobile';
        } elseif (strpos($userAgent, 'tablet') !== false || 
                  strpos($userAgent, 'ipad') !== false) {
            return 'tablet';
        } else {
            return 'desktop';
        }
    }

    /**
     * 返回未授权响应
     */
    private function unauthorized(string $message, string $code = 'UNAUTHORIZED'): Response
    {
        return response()->json([
            'success' => false,
            'code' => 401,
            'message' => $message,
            'error_code' => $code,
            'data' => null
        ], 401);
    }
}
