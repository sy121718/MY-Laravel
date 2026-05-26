<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Admin\SysAdminRoleModel;
use Illuminate\Support\Facades\DB;

class AssignRoles
{
    public function __construct(
        protected SysAdminRoleModel $adminRoleModel
    ) {}

    /**
     * 分配角色给管理员
     * @param int $adminId
     * @param array $roleIds
     * @return void
     */
    public function handle(int $adminId, array $roleIds): void
    {
        // 简单同步逻辑: 删除旧的，添加新的
        // 或者使用 sync() 如果 adminRoleModel 是 pivot 模型，但通常手动处理更灵活或者性能更好
        // 这里假设 SysAdminRoleModel 是中间表模型，没有直接的 BelongsToMany 关系定义在 AdminModel 上（虽然可能有）
        // 如果 AdminModel 有 roles() 关联，可以直接 $admin->roles()->sync($roleIds)

        // 使用 DB 事务操作，确保一致性
        DB::beginTransaction();

        try {
            $this->adminRoleModel->where('admin_id', $adminId)->delete();

            $data = [];
            foreach ($roleIds as $roleId) {
                $data[] = [
                    'admin_id' => $adminId,
                    'role_id' => $roleId,
                    // 'created_at' => now(), // if timestamps are needed
                ];
            }
            if (!empty($data)) {
                $this->adminRoleModel->insert($data);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
