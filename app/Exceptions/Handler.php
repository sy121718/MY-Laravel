<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Auth\AuthenticationException;
use PDOException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        ValidationException::class,
        ModelNotFoundException::class,
        \InvalidArgumentException::class,
        AuthenticationException::class,  // 认证异常不记录日志
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $e)
    {
        // 如果是API请求，返回JSON格式
        if ($request->is('api/*') || $request->expectsJson()) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * 处理API异常，返回统一的JSON格式
     */
    protected function handleApiException(Request $request, Throwable $e): JsonResponse
    {
        $code = 500;
        $message = '服务器内部错误';
        $data = null;

        // // 数据库连接异常
        // if ($e instanceof QueryException || $e instanceof PDOException) {
        //     $code = 500;
        //     $message = '数据库连接错误，请联系管理员';
        //     // 不暴露具体的数据库错误信息
        //     $hideDebug = true;
            
        //     \Log::error('数据库连接错误', [
        //         'message' => $e->getMessage(),
        //         'code' => $e->getCode(),
        //         'file' => $e->getFile(),
        //         'line' => $e->getLine()
        //     ]);
        // }
        // 认证异常 (会话失效/未登录)
        if ($e instanceof AuthenticationException) {
            $code = 401;
            $message = '会话已失效,请重新登录';
            $hideDebug = true;  // 认证异常不显示debug信息
        }
        // 验证异常 (表单验证失败)
        elseif ($e instanceof ValidationException) {
            $code = 422;
            $message = '数据验证失败';
            $data = $e->errors();
        }
        // 模型未找到异常
        elseif ($e instanceof ModelNotFoundException) {
            $code = 404;
            $message = '数据不存在';
        }
        // 参数错误异常 (业务逻辑错误) - 专用于字段验证，隐藏debug信息
        elseif ($e instanceof \InvalidArgumentException) {
            $code = $e->getCode() ?: 400;  // 使用异常中的code，默认400
            $message = $e->getMessage();
            // InvalidArgumentException是业务逻辑异常，不显示debug信息
            $hideDebug = true;
        }
        // 运行时异常
        elseif ($e instanceof \RuntimeException) {
            $code = $e->getCode() ?: 400;  // 使用异常中的code，默认400
            $message = $e->getMessage();
        }
        // 其他异常
        else {
            $code = 500;
            $message = config('app.debug') ? $e->getMessage() : '服务器内部错误';
        }

        $response = [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ];

        // 开发环境添加调试信息
        // InvalidArgumentException (paramError) 专用于业务逻辑，默认隐藏debug
        if (config('app.debug') && !isset($hideDebug)) {
            $response['debug'] = [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ];
        }

        return response()->json($response, 200); // HTTP状态码固定为200，业务状态码在响应体中
    }
}