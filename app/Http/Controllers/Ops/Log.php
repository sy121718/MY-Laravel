<?php
declare(strict_types=1);

namespace App\Http\Controllers\Ops;

use App\Http\Controllers\Controller;
use App\Service\Ops\LoginLog as LoginLogAction;
use App\Service\Ops\OperationLog as OperationLogAction;
use App\Http\Requests\LogRequest;
use Illuminate\Http\JsonResponse;

/**
 * 日志管理控制器
 * 处理登录日志和操作日志查询
 */
class Log extends Controller
{
    /**
     * 获取登录日志列表
     */
    public function getLoginLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(LoginLogAction\GetList::class)->handle($data);
        return $this->success($result, '获取登录日志列表成功');
    }

    /**
     * 获取操作日志列表
     */
    public function getOperationLogList(LogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(OperationLogAction\GetList::class)->handle($data);
        return $this->success($result, '获取操作日志列表成功');
    }
}
