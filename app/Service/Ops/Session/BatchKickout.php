<?php
declare(strict_types=1);

namespace App\Service\Ops\Session;

use App\Models\Admin\SysAdminSessionsModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 批量踢出会话
 *
 * 负责批量将指定会话下线，包括：
 * - JWT Token 失效
 * - 会话状态更新为失效
 *
 * @package App\Service\Ops\Session
 */
class BatchKickout
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel
    ) {}

    /**
     * 批量踢出会话
     *
     * @param array $data 参数，包含：
     *                    - ids: 会话ID数组（必填）
     * @return int 成功踢出的会话数量
     */
    public function handle(array $data): int
    {
        $ids = $data['ids'] ?? [];
        empty($ids) && paramError('会话ID不能为空');

        $sessions = $this->sessionModel->whereIn('id', $ids)->get();
        $count = 0;

        foreach ($sessions as $session) {
            if ($session->status !== 1) continue;

            try {
                !empty($session->jwt_token) && JWTAuth::setToken($session->jwt_token)->invalidate();
            } catch (\Exception $e) {
                // ignore
            }

            $session->status = 0;
            $session->save();
            $count++;
        }

        return $count;
    }
}
