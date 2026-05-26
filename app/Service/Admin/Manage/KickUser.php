<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminSessionsModel;

/**
 * 踢用户下线
 *
 * 负责将指定管理员的所有会话强制失效
 *
 * @package App\Service\Admin\Manage
 */
class KickUser
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysAdminSessionsModel $sessionsModel
    ) {}

    /**
     * 踢用户下线
     *
     * @param int $userId 管理员ID
     * @return void
     */
    public function handle(int $userId): void
    {
        $userId > 0 || paramError('用户ID不能为空');

        $admin = $this->adminModel->find($userId);
        !$admin && paramError('用户不存在', 404);

        // 将该用户的所有会话状态设置为失效
        $this->sessionsModel
            ->where('admin_id', $userId)
            ->update([
                'status' => 0,
                'expires_at' => time() * 1000,
            ]);
    }
}
