<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;

/**
 * 获取管理员完整信息
 *
 * 获取管理员的完整信息，包括：
 * - 基本信息
 * - 角色列表
 * - 会话记录
 * - 社交账号绑定
 *
 * @package App\Service\Admin\Manage
 */
class GetAdminFullInfo
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 获取管理员完整信息
     *
     * @param int $id 管理员ID
     * @return array 管理员完整信息数组（不含密码）
     */
    public function handle(int $id): array
    {
        $id > 0 || paramError('管理员ID不能为空');

        $admin = $this->adminModel
            ->with(['roles', 'sessions', 'socialAccounts'])
            ->find($id);

        !$admin && paramError('管理员不存在', 404);

        $adminData = $admin->toArray();
        unset($adminData['password']);

        return $adminData;
    }
}
