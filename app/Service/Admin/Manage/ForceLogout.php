<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminSessionsModel;
use App\Service\Log\RecordOperation;

/**
 * 强制管理员下线
 *
 * 负责强制管理员退出登录，可指定会话或全部会话
 */
class ForceLogout
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysAdminSessionsModel $sessionsModel
    ) {}

    /**
     * 强制管理员下线
     *
     * @param array $data 下线参数，包含：
     *                    - admin_id: 管理员ID（必填）
     *                    - session_id: 会话ID（可选，不传则强制所有会话下线）
     * @return void
     */
    public function handle(array $data): void
    {
        $adminId = (int)($data['admin_id'] ?? 0);
        $sessionId = (int)($data['session_id'] ?? 0);

        $adminId > 0 || paramError('管理员ID不能为空');

        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在', 404);

        $query = $this->sessionsModel->where('admin_id', $adminId);

        // 如果指定了session_id，只删除该会话
        if ($sessionId > 0) {
            $query->where('id', $sessionId);
        }

        $affectedSessions = $query->update([
            'status' => 0,
            'expires_at' => time() * 1000, // 设置为当前时间（毫秒）
        ]);

        // 记录操作日志
        RecordOperation::success(
            '强制管理员下线',
            ['admin_id' => $adminId, 'username' => $admin->username, 'session_id' => $sessionId],
            ['admin_id' => $adminId, 'affected_sessions' => $affectedSessions]
        );
    }
}
