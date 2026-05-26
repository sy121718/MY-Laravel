<?php
declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Service\IpBlacklist as IpBlacklistService;
use App\Http\Requests\IpBlacklistRequest;
use Illuminate\Http\JsonResponse;

/**
 * IP 拉黑控制器
 *
 * 负责 IP 拉黑管理的接口响应
 */
class IpBlacklist extends Controller
{
    /**
     * 获取 IP 拉黑列表
     */
    public function index(IpBlacklistRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(IpBlacklistService\GetList::class)->handle($data);
        return $this->success($result, '获取 IP 拉黑列表成功');
    }

    /**
     * 拉黑 IP
     */
    public function ban(IpBlacklistRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(IpBlacklistService\Ban::class)->handle($data);
        return $this->success($result, 'IP 拉黑成功');
    }

    /**
     * 解除 IP 拉黑
     */
    public function unban(IpBlacklistRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(IpBlacklistService\Unban::class)->handle($data);
        return $this->success($result, '解除拉黑成功');
    }

    /**
     * 批量解除 IP 拉黑
     */
    public function batchUnban(IpBlacklistRequest $request): JsonResponse
    {
        $data = $request->validated();
        $action = app(IpBlacklistService\Unban::class);
        $count = 0;

        foreach ($data['ids'] as $id) {
            $action->handle(['id' => $id]);
            $count++;
        }

        return $this->success(['count' => $count], "成功解除 {$count} 条拉黑记录");
    }

    /**
     * 检查 IP 是否被拉黑
     */
    public function check(IpBlacklistRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = app(IpBlacklistService\CheckIp::class)->handle($data['ip_address']);

        if (!$result) {
            return $this->success(['is_banned' => false, 'ban_info' => null], 'IP 未被拉黑');
        }

        return $this->success(['is_banned' => true, 'ban_info' => $result], 'IP 已被拉黑');
    }
}
