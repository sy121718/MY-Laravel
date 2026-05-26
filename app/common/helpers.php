<?php
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;


/**
 * 全局业务异常抛出函数 - 参数/字段验证错误
 * @param int $code 业务错误码 - 默认400
 * 401 - 未认证/登录过期
 * 403 - 权限不足/访问被拒绝
 * 404 - 资源不存在/数据未找到
 * @throws \InvalidArgumentException 业务逻辑参数异常
 */
function paramError(string $message, int $code = 400)
{
    // 健壮性处理：确保code是有效的HTTP状态码
    $code = (int) $code; // 强制转换为整数

    // 验证状态码范围 (100-599 是有效的HTTP状态码范围)
    if ($code < 100 || $code > 599) {
        $code = 400; // 无效状态码时使用默认值400
    }
    // 常用业务状态码白名单验证（可选，更严格的控制）
    $allowedCodes = [
        400, 401, 403, 404, 409, 422, // 4xx 客户端错误
        500, 502, 503, 504            // 5xx 服务器错误
    ];
    // 如果不在白名单中，使用默认400（可根据需要启用此验证）
    if (!in_array($code, $allowedCodes)) {
        $code = 400;
    }

    throw new \InvalidArgumentException($message, $code);
}


/**
 * - message: 响应消息 (string)
 * - data: 响应数据 (mixed)
 * - code: 业务状态码 (int) 默认200
 * @return \Illuminate\Http\JsonResponse JSON响应对象
 * 
 * @example 使用示例
 * success('操作成功');                    // 只传消息
 * success('获取成功', $userData);         // 消息 + 数据
 * success($userData);                    // 只传数据，使用默认消息
 * success('创建成功', $newUser, 201);     // 完整参数
 */
function success($messageOrData = '操作成功', $data = null, int $code = 200): \Illuminate\Http\JsonResponse
{
    // 智能参数检测：如果第一个参数不是字符串，则认为是数据
    if (!is_string($messageOrData)) {
        $data = $messageOrData;          // 第一个参数作为数据
        $message = '操作成功';           // 使用默认消息
    } else {
        $message = $messageOrData;       // 第一个参数作为消息
    }
    
    return response()->json([
        'success' => true,
        'code' => $code,
        'message' => $message,
        'data' => $data,
    ]);
}

/**
 * 获取当前JWT认证用户信息（按需获取字段）

 * - id: 用户ID (int)
 * - username: 用户名 (string)
 * - nickname: 昵称 (string)
 * - email: 邮箱 (string|null)
 * - is_admin: 是否超级管理员 (bool)
 * - status: 用户状态 (int) 1=正常 2=禁用 3=封禁
 * @param string|null $field 指定字段名，不传则返回全部信息
 * @return mixed 返回用户信息数组或指定字段值
 * @throws \InvalidArgumentException 用户未登录或字段不存在时抛出异常

 */
/**
 * 获取当前时间（UTC）
 * @return string 当前时间的 datetime 格式，与数据库保持一致
 */
function millisecond(): string
{
    return \Carbon\Carbon::now('UTC')->format('Y-m-d H:i:s.v');
}

/**
 * 获取当前JWT认证用户信息（按需获取字段）
 * @param string|null $field 指定字段名，不传则返回全部信息
 * @return mixed 返回用户信息数组或指定字段值
 * @throws \InvalidArgumentException 用户未登录或字段不存在时抛出异常
 */
function currentUser(?string $field = null)
{
    // 优先尝试获取JWT认证用户（包括测试环境）
    $user = auth('admin')->user();

    // CLI 环境且没有认证用户时，返回默认测试用户
    if (app()->runningInConsole() && !$user) {
        $userInfo = [
            'id' => 1,
            'username' => 'cli_test_user',
            'nickname' => 'CLI测试用户',
            'email' => 'test@example.com',
            'is_admin' => true,
            'status' => 1,
        ];

        if ($field !== null) {
            if (!array_key_exists($field, $userInfo)) {
                paramError("用户字段 '{$field}' 不存在", 400);
            }
            return $userInfo[$field];
        }

        return $userInfo;
    }

    // 获取JWT认证用户，未登录时抛出401异常
    $user = $user ?: paramError('用户未登录或会话已过期', 401);

    // 构建标准化用户信息数组
    $userInfo = [
        'id' => $user->id,                                    // 用户ID
        'username' => $user->username,                        // 用户名
        'nickname' => $user->nickname ?? $user->username,    // 昵称，默认使用用户名
        'email' => $user->email,                             // 邮箱
        'is_admin' => (bool) $user->is_admin,                // 是否超管（强制转布尔）
        'status' => $user->status,                           // 用户状态
    ];

    // 如果指定了字段，返回该字段值
    if ($field !== null) {
        // 验证字段是否存在
        if (!array_key_exists($field, $userInfo)) {
            paramError("用户字段 '{$field}' 不存在", 400);
        }
        return $userInfo[$field];
    }

    // 返回全部用户信息
    return $userInfo;
}
