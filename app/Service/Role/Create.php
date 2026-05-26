<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleMenuModel;
use App\Models\Role\SysRoleModel;
use App\Service\Role\Dto\CreateRoleDto;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

class Create
{
    public function __construct(
        protected SysRoleModel $roleModel,
        protected SysRoleMenuModel $roleMenuModel
    ) {}

    /**
     * 创建角色
     */
    public function handle(CreateRoleDto $dto): array
    {
        !$this->roleModel->isFieldUnique(['role_code' => $dto->roleCode])
            && paramError("角色标识 {$dto->roleCode} 已存在");

        DB::beginTransaction();

        try {
            $dbData = $dto->toDbArray();
            unset($dbData['menu_ids']); // 移除非数据库字段
            $dbData['create_by'] = currentUser('id') ?? 1;
            $dbData['create_time'] = now();

            $role = $this->roleModel->create($dbData);

            !empty($dto->menuIds) && $role->menus()->sync($dto->menuIds);

            // 记录操作日志
            RecordOperation::success(
                '创建角色',
                ['role_code' => $dto->roleCode, 'role_name' => $dto->roleName, 'menu_ids' => $dto->menuIds],
                ['id' => $role->id]
            );

            $result = $role->load(['menus'])->toArray();
            // 添加 menu_ids 字段到返回结果
            $result['menu_ids'] = array_column($result['menus'] ?? [], 'id');
            unset($result['menus']);

            DB::commit();
            return CreateRoleDto::dbToFront($result);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
