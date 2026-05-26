<?php
declare(strict_types=1);

namespace App\Service\Menu;

use App\Models\Menu\SysMenuPermissionModel;
use App\Models\Menu\SysMenusModel;
use App\Service\Menu\Dto\UpdateMenuDto;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

class Update
{
    public function __construct(
        protected SysMenusModel $menuModel,
        protected SysMenuPermissionModel $menuPermissionModel
    ) {}

    /**
     * 更新菜单
     */
    public function handle(UpdateMenuDto $dto): array
    {
        $menu = $this->menuModel->find($dto->id);
        !$menu && paramError("菜单ID ={$dto->id}的菜单不存在");

        if ($dto->menuCode && $dto->menuCode !== $menu->menu_code) {
             !$this->menuModel->isFieldUnique(['menu_code' => $dto->menuCode], $dto->id)
                 && paramError("菜单标识码 {$dto->menuCode} 已存在");
        }

        if ($dto->parentId !== null) {
            ($dto->parentId === $dto->id) && paramError('不能将自己设为父菜单');
            $dto->parentId > 0 && !$this->menuModel->where('id', $dto->parentId)->exists()
                && paramError("父级菜单ID {$dto->parentId} 不存在");
        }

        $oldData = $menu->toArray();

        DB::beginTransaction();

        try {
            $updateData = $dto->toDbArrayFiltered();
            unset($updateData['id'], $updateData['permission_ids']); // 移除非数据库字段

            $menu->update($updateData);

            $menu->permissions()->sync($dto->permissionIds);

            // 记录操作日志
            RecordOperation::success(
                '更新菜单',
                ['id' => $dto->id, 'old_data' => $oldData],
                ['id' => $dto->id, 'permission_ids' => $dto->permissionIds]
            );

            $result = $menu->load(['permissions'])->toArray();
            // 添加 permission_ids 字段到返回结果
            $result['permission_ids'] = array_column($result['permissions'] ?? [], 'id');
            unset($result['permissions']);

            DB::commit();
            return UpdateMenuDto::dbToFront($result);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
