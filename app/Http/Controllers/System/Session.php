<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\Ops\Session as SessionService;
use App\Http\Requests\SessionRequest;
use Illuminate\Http\JsonResponse;

/**
 * 会话管理控制器 - Laravel版本
 */
class Session extends Controller
{
    /**
     * 会话列表 - RESTful风格
     */
    public function index(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(SessionService\GetList::class)->handle($data);
        return $this->success($result, '获取会话列表成功');
    }

    /**
     * 获取会话详情 - RESTful风格
     */
    public function show(SessionRequest $request, int $id): JsonResponse
    {
        $result = app(SessionService\GetInfo::class)->handle($id);
        return $this->success($result, '获取会话详情成功');
    }

    /**
     * 强制下线会话
     */
    public function kickout(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $id = $data['id'] ?? $data['session_id'] ?? null;
        $result = app(SessionService\Kickout::class)->handle($id);
        return $this->success($result, '强制下线成功');
    }

    /**
     * 批量强制下线会话
     */
    public function batchKickout(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(SessionService\BatchKickout::class)->handle($data);
        return $this->success($result, "成功强制下线 {$result} 个会话");
    }

    /**
     * 获取会话统计信息
     * TODO: 需要创建 SessionService\GetStatistics Action
     */
    public function statistics(SessionRequest $request): JsonResponse
    {
        // 暂时直接返回统计信息
        $total = \App\Models\Admin\SysAdminSessionsModel::where('status', 1)->count();
        $active = \App\Models\Admin\SysAdminSessionsModel::where('status', 1)
            ->where('expired_at', '>', time())
            ->count();

        return $this->success([
            'total' => $total,
            'active' => $active,
            'expired' => $total - $active,
        ], '获取会话统计成功');
    }

    /**
     * 清理过期会话
     */
    public function clean(SessionRequest $request): JsonResponse
    {
        $result = app(SessionService\CleanExpired::class)->handle();
        return $this->success(['count' => $result], "成功清理 {$result} 个过期会话");
    }

    /**
     * 获取管理员活跃会话
     * TODO: 需要创建 SessionService\GetAdminSessions Action
     */
    public function getAdminSessions(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $adminId = $data['admin_id'] ?? null;

        !$adminId && paramError('管理员ID不能为空');

        $result = \App\Models\Admin\SysAdminSessionsModel::where('admin_id', $adminId)
            ->where('status', 1)
            ->orderBy('last_activity', 'desc')
            ->get();

        return $this->success($result, '获取管理员会话成功');
    }

    /**
     * 创建会话
     */
    public function store(SessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(SessionService\CreateSession::class)->handle($data);
        return $this->success($result, '创建会话成功');
    }
}
