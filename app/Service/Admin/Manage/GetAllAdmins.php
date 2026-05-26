<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;

/**
 * 获取所有管理员
 *
 * 获取所有管理员列表（不分页），用于下拉选择等场景
 *
 * @package App\Service\Admin\Manage
 */
class GetAllAdmins
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 获取所有管理员列表
     *
     * @param array $data 查询参数，可包含：
     *                    - status: 状态筛选（0或1）
     * @return array 管理员列表数组
     */
    public function handle(array $data): array
    {
        return $this->adminModel
            ->select(['id', 'username', 'nickname', 'avatar', 'email', 'phone', 'status', 'is_admin', 'last_login_time'])
            ->when(isset($data['status']), fn($q) => $q->where('status', (int)$data['status']))
            ->orderBy('id', 'desc')
            ->get()
            ->toArray();
    }
}
