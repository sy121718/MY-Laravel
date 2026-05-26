<?php

declare(strict_types=1);

namespace App\Service\Admin\Auth;

use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\Hash;

/**
 * 管理员密码重置
 *
 * 负责重置管理员的登录密码，通常由管理员在后台操作
 * 使用场景：管理员忘记密码或需要强制重置密码
 *
 * @package App\Service\Admin\Auth
 */
class ResetPassword
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 重置管理员密码
     *
     * @param array $data 重置数据，包含：
     *                    - admin_id: 管理员ID
     *                    - new_password: 新密码
     * @return void
     */
    public function handle(array $data): void
    {
        // 权限验证：只有超级管理员可以重置他人密码
        $isSuperAdmin = currentUser('is_admin') == 1;
        $currentUserId = currentUser('id');

        $adminId = (int) ($data['admin_id'] ?? 0);
        $newPassword = $data['new_password'] ?? '';

        $adminId > 0 || paramError('管理员ID不能为空');
        !empty($newPassword) || paramError('新密码不能为空');

        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在');

        // 不能重置超级管理员的密码
        if ($admin->is_admin == 1 && !$isSuperAdmin) {
            paramError('无权重置超级管理员密码', 403);
        }

        // 不能重置他人密码（除非是超管）
        if (!$isSuperAdmin && $currentUserId != $adminId) {
            paramError('无权重置他人密码', 403);
        }



    }
}

