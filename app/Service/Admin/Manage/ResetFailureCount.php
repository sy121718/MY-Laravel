<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;

/**
 * 重置登录失败次数
 *
 * 负责重置管理员的登录失败计数，允许其重新尝试登录
 *
 * @package App\Service\Admin\Manage
 */
class ResetFailureCount
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 重置登录失败次数
     *
     * @param array $data 参数，包含：
     *                    - id: 管理员ID（必填）
     * @return void
     */
    public function handle(array $data): void
    {
        $id = (int)($data['id'] ?? 0);
        $id > 0 || paramError('管理员ID不能为空');

        $admin = $this->adminModel->find($id);
        !$admin && paramError('管理员不存在', 404);

        $admin->login_failure_count = 0;
        $admin->save();
    }
}
