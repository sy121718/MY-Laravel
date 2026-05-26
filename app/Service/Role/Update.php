<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleMenuModel;
use App\Models\Role\SysRoleModel;
use App\Service\Role\Dto\UpdateRoleDto;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

class Update
{
    public function __construct(
        protected SysRoleModel $roleModel,
        protected SysRoleMenuModel $roleMenuModel
    ) {}

    /**
     * 更新角色
     */
    public function handle(UpdateRoleDto $dto): array
    {
        $role = $this->roleModel->find($dto->id);
        !$role && paramError('角色不存在');

        if ($dto->roleCode && $dto->roleCode !== $role->role_code) {
             !$this->roleModel->isFieldUnique(['role_code' => $dto->roleCode], $dto->id)
                 && paramError("角色标识 {$dto->roleCode} 已存在");
        }

        $oldData = $role->toArray();

        DB::beginTransaction();

        try {
            $updateData = $dto->toDbArrayFiltered();
            unset($updateData['id'], $updateData['menu_ids']); // 移除非数据库字段

            $role->update($updateData);
            $role->menus()->sync($dto->menuIds);

            // 记录操作日志
            RecordOperation::success(
                '更新角色',
                ['id' => $dto->id, 'old_data' => $oldData],
                ['id' => $dto->id, 'menu_ids' => $dto->menuIds]
            );

            $result = $role->load(['menus'])->toArray();
            // 添加 menu_ids 字段到返回结果
            $result['menu_ids'] = array_column($result['menus'] ?? [], 'id');
            unset($result['menus']);

            DB::commit();
            return UpdateRoleDto::dbToFront($result);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
