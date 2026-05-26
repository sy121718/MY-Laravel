<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Service\Log\RecordOperation;

/**
 * 解封管理员
 *
 * 负责解封已封禁的管理员账号，恢复其登录权限
 */
class UnbanAdmin
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 解封管理员
     *
     * @param array $data 解封参数，包含：
     *                    - id: 管理员ID（必填）
     * @return void
     */
    public function handle(array $data): void
    {
        $id = (int)($data['id'] ?? 0);
        $id > 0 || paramError('管理员ID不能为空');

        $admin = $this->adminModel->find($id);
        !$admin && paramError('管理员不存在', 404);

        $admin->status = 1;
        $admin->login_failure_count = 0;
        $admin->save();

        // 记录操作日志
        RecordOperation::success(
            '解封管理员',
            ['id' => $id, 'username' => $admin->username],
            ['id' => $id]
        );
    }
}
