<?php
declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SysAdminModel;
use App\Models\System\SysDepartmentModel;
use App\Models\System\SysPositionModel;
use App\Models\System\SysUserPositionModel;
use Illuminate\Support\Facades\DB;

/**
 * 岗位管理服务层 - Laravel版本
 */
class PositionService
{
    public function __construct(
        protected SysPositionModel $positionModel,
        protected SysDepartmentModel $deptModel,
        protected SysAdminModel $adminModel,
        protected SysUserPositionModel $userPositionModel,
    ) {}

    /**
     * 获取岗位列表
     */
    public function getList(array $data = []): array
    {
        $whereConditions = $this->positionModel->parseWhere($data);
        $orderConditions = $this->positionModel->parseOrder($data);
        $searchKeyword = $data['search'] ?? null;

        $positions = $this->positionModel
            ->with(['creator', 'department'])
            ->where($whereConditions)
            ->when($searchKeyword, function($query) use ($searchKeyword) {
                $query->whereMultiLike($searchKeyword);
            })
            ->orderBy($orderConditions['field'] ?? 'sort_order', $orderConditions['direction'] ?? 'asc')
            ->get();

        return $positions->toArray();
    }

    /**
     * 根据ID获取岗位详情
     */
    public function getInfo(int $id): array
    {
        // with预加载在最前面，包含关联信息
        $position = $this->positionModel
            ->with(['creator', 'updater', 'department'])
            ->find($id);
        if (!$position) {
            paramError('岗位不存在');
        }
        return $position->toArray();
    }

    /**
     * 创建岗位
     */
    public function create(array $data): array
    {
        !$this->positionModel->isFieldUnique(['position_code' => $data['position_code']]) 
            && paramError("岗位标识 {$data['position_code']} 已存在");
        $this->deptModel->find($data['dept_id']) ?: paramError('所属部门不存在');
        DB::beginTransaction();
        try {
            $position = $this->positionModel->create($data);
            DB::commit();
            $position->load(['department']);
            return $position->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 更新岗位
     */
    public function update(int $id, array $data): array
    {
        empty($data) && paramError('更新数据不能为空');

        $position = $this->positionModel->find($id);
        $position ?: paramError("岗位ID {$id} 不存在");

        if (!empty($data['position_code']) && $data['position_code'] !== $position->position_code) {
            !$this->positionModel->isFieldUnique(['position_code' => $data['position_code']], $id) 
                && paramError("岗位标识 {$data['position_code']} 已存在");
        }

        DB::beginTransaction();
        
        try {
            $position->update($data);
            DB::commit();
            $position->load(['department']);
            return $position->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 批量删除岗位
     */
    public function batchDelete(array $data): int
    {
        $ids = $data['ids'] ?: paramError('请选择要删除的岗位');
        
        DB::beginTransaction();
        
        try {
            // 检查岗位是否存在
            $positions = $this->positionModel->whereIn('id', $ids)->get();
            count($positions) !== count($ids) && paramError('部分岗位不存在');
            
            // 检查是否有用户关联
            $userCount = $this->userPositionModel->whereIn('position_id', $ids)->count();
            $userCount > 0 && paramError("岗位存在关联的用户，无法删除");

            // 删除岗位关联和岗位本身
            $this->userPositionModel->whereIn('position_id', $ids)->delete();
            $deletedCount = $this->positionModel->whereIn('id', $ids)->delete();

            DB::commit();
            return $deletedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

 
    /**
     * 根据部门ID获取岗位列表
     */
    public function getPositionsByDept(array $data): array
    {
        $deptId = $data['dept_id'] ?? null;
        $deptId ?: paramError('部门ID不能为空');

        $positions = $this->positionModel
            ->select('id', 'position_name', 'position_code')
            ->where([
                ['dept_id', '=', $deptId],
                ['status', '=', 1]
            ])
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $options = [];
        foreach ($positions as $position) {
            $options[] = [
                'value' => $position->id,
                'label' => $position->position_name,
                'code' => $position->position_code
            ];
        }

        return $options;
    }

    /**
     * 分配岗位给管理员
     */
    public function assignPositionsToAdmin(array $data): bool
    {
        $adminId = $data['admin_id'] ?? null;
        $positionIds = $data['position_ids'] ?? [];
        $mainPositionId = $data['main_position_id'] ?? null;

        $adminId ?: paramError('管理员ID不能为空');
        empty($positionIds) && paramError('请选择要分配的岗位');

        // 检查管理员是否存在
        $this->adminModel->find($adminId) ?: paramError('管理员不存在');

        DB::beginTransaction();
        
        try {
            // 删除原有岗位关联
            $this->userPositionModel->where('user_id', $adminId)->delete();

            // 分配新岗位
            $this->assignUserPositions($adminId, $positionIds, $mainPositionId);

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 移除管理员的指定岗位
     */
    public function removePositionFromAdmin(array $data): bool
    {
        $adminId = $data['admin_id'] ?? null;
        $positionId = $data['position_id'] ?? null;

        $adminId ?: paramError('管理员ID不能为空');
        $positionId ?: paramError('岗位ID不能为空');

        $relation = $this->userPositionModel
            ->where([
                ['user_id', '=', $adminId],
                ['position_id', '=', $positionId]
            ])
            ->first();

        $relation ?: paramError('岗位关联不存在');

        return $relation->delete();
    }

    /**
     * 分配用户岗位的私有方法
     */
    private function assignUserPositions(int $adminId, array $positionIds, ?int $mainPositionId = null): void
    {
        foreach ($positionIds as $positionId) {
            $this->userPositionModel->create([
                'user_id' => $adminId,
                'position_id' => $positionId,
                'is_main' => ($positionId == $mainPositionId) ? 1 : 0
            ]);
        }
    }

    
}