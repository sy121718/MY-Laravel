<?php
declare(strict_types=1);

namespace App\Service\Menu;

use App\Models\Menu\SysMenuPermissionModel;
use App\Models\Menu\SysMenusModel;
use App\Service\Menu\Dto\CreateMenuDto;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;

class Create
{
    public function __construct(
        protected SysMenusModel $menuModel,
        protected SysMenuPermissionModel $menuPermissionModel
    ) {}

    /**
     * 创建菜单
     */
    public function handle(CreateMenuDto $dto): array
    {
        !$this->menuModel->isFieldUnique(['menu_code' => $dto->menuCode])
            && paramError("菜单标识码 {$dto->menuCode} 已存在");

        $dto->parentId > 0 && !$this->menuModel->where('id', $dto->parentId)->exists()
            && paramError("父级菜单ID {$dto->parentId} 不存在");

        DB::beginTransaction();

        try {
            $dbData = $dto->toDbArray();
            unset($dbData['permission_ids']); // 移除非数据库字段
            $dbData['parent_id'] = $dbData['parent_id'] ?? 0;
            $dbData['create_time'] = now();

            $menu = $this->menuModel->create($dbData);

            !empty($dto->permissionIds) && $menu->permissions()->sync($dto->permissionIds);

            // 记录操作日志
            RecordOperation::success(
                '创建菜单',
                ['menu_code' => $dto->menuCode, 'menu_name' => $dto->menuName, 'parent_id' => $dto->parentId],
                ['id' => $menu->id]
            );

            $result = $menu->load(['permissions'])->toArray();
            // 添加 permission_ids 字段到返回结果
            $result['permission_ids'] = array_column($result['permissions'] ?? [], 'id');
            unset($result['permissions']);

            DB::commit();
            return CreateMenuDto::dbToFront($result);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
