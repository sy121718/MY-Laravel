<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Service\Log\RecordOperation;

/**
 * 封禁管理员
 *
 * 负责封禁管理员账号，禁止其登录系统
 */
class BanAdmin
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 封禁管理员
     *
     * @param array $data 封禁参数，包含：
     *                    - id: 管理员ID（必填）
     * @return void
     */
    public function handle(array $data): void
    {
        $id = (int)($data['id'] ?? 0);
        $id > 0 || paramError('管理员ID不能为空');

        $admin = $this->adminModel->find($id);
        !$admin && paramError('管理员不存在', 404);

        $admin->is_admin === 1 && paramError('超级管理员不能封禁');

        $admin->status = 0;
        $admin->save();

        // 记录操作日志
        RecordOperation::success(
            '封禁管理员',
            ['id' => $id, 'username' => $admin->username],
            ['id' => $id]
        );
    }
}
