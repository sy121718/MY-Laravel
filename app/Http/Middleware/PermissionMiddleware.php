<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\Permission\PermissionService;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * 权限验证中间件
 *
 * 从JWT获取用户ID → 查询数据库验证权限
 */
class PermissionMiddleware
{
    public function __construct(
        protected PermissionService $permissionService,
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth('admin')->user();
        
        Log::info('========== 权限中间件开始 ==========');
        Log::info('请求信息', [
            'path' => $request->path(),
            'method' => $request->method(),
            'full_url' => $request->fullUrl(),
            'ip' => $request->ip()
        ]);
        
        // 用户验证
        $validationResult = match(true) {
            !$user => ['code' => 401, 'message' => '用户未登录'],
            $user->status != 1 => ['code' => 403, 'message' => '账户已被禁用'],
            $user->is_admin == 1 => null,  // 超级管理员直接放行
            default => 'check_permission'
        };
        
        if ($user) {
            Log::info('用户信息', [
                'user_id' => $user->id,
                'username' => $user->username,
                'is_admin' => $user->is_admin,
                'status' => $user->status
            ]);
        } else {
            Log::warning('用户未登录');
        }
        
        // 未登录或账户禁用
        if (is_array($validationResult)) {
            Log::warning('用户验证失败', $validationResult);
            return response()->json([
                'success' => false,
                'code' => $validationResult['code'],
                'message' => $validationResult['message'],
                'data' => null
            ], $validationResult['code']);
        }

        // 超级管理员放行
        if ($validationResult === null) {
            Log::info('超级管理员直接放行');
            return $next($request);
        }
        
        // 普通用户权限检查
        $apiPath = '/' . $request->path();
        $httpMethod = $request->method();
        
        Log::info('开始权限检查', [
            'user_id' => $user->id,
            'api_path' => $apiPath,
            'http_method' => $httpMethod
        ]);
        
        // 启用SQL查询日志
        DB::enableQueryLog();

        // 修改后的权限检查逻辑，按钮级别权限验证
        $hasPermission = $this->permissionService->checkUserPermission(
            $user->id,
            $apiPath,
            $httpMethod
        );
        
        // 获取执行的SQL
        $queries = DB::getQueryLog();
        Log::info('权限检查执行的SQL', [
            'sql_count' => count($queries),
            'queries' => $queries
        ]);
        
        Log::info('权限检查结果', [
            'has_permission' => $hasPermission,
            'user_id' => $user->id,
            'api_path' => $apiPath,
            'http_method' => $httpMethod
        ]);
        
        if (!$hasPermission) {
            Log::warning('权限验证失败 - 403', [
                'user_id' => $user->id,
                'username' => $user->username,
                'api_path' => $apiPath,
                'http_method' => $httpMethod,
                'executed_queries' => $queries
            ]);
            
            app(RecordOperation::class)->handle([
                'operation' => '权限验证失败',
                'api_path' => $apiPath,
                'http_method' => $httpMethod,
                'result' => 0,
                'content' => "用户 {$user->username} 尝试访问 {$httpMethod} {$apiPath} 但权限不足",
            ]);

            return response()->json([
                'success' => false,
                'code' => 403,
                'message' => '权限不足，无法访问该资源',
                'data' => null
            ], 403);
        }

        Log::info('权限验证通过，放行请求');
        Log::info('========== 权限中间件结束 ==========');

        return $next($request);
    }
}

