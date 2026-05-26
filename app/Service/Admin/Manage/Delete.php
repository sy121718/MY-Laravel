<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminRoleModel;
use App\Models\Admin\SysAdminSessionsModel;
use App\Models\Admin\SysAdminSocialModel;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

/**
 * 删除管理员
 *
 * 负责删除管理员账号及其关联数据，包括：
 * - 角色关联
 * - 会话记录
 * - 社交账号绑定
 */
class Delete
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected SysAdminRoleModel $adminRoleModel,
        protected SysAdminSessionsModel $sessionsModel,
        protected SysAdminSocialModel $adminSocialModel
    ) {}

    /**
     * 删除管理员
     *
     * @param array $data 删除参数，包含：
     *                    - id: 管理员ID（必填）
     * @return bool 删除成功返回 true
     */
    public function handle(array $data): bool
    {
        $id = (int)($data['id'] ?? 0);
        $admin = $this->adminModel->find($id);
        !$admin && paramError('管理员不存在');

        ($admin->is_admin === 1) && paramError('不能删除超级管理员');

        $deletedAdmin = $admin->toArray();

        DB::beginTransaction();
        try {
            $this->adminRoleModel->where('admin_id', $id)->delete();
            $this->sessionsModel->where('admin_id', $id)->delete();
            $this->adminSocialModel->where('admin_id', $id)->delete();
            $admin->delete();

            // 记录操作日志
            RecordOperation::success(
                '删除管理员',
                ['id' => $id, 'username' => $deletedAdmin['username']],
                ['id' => $id]
            );

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
