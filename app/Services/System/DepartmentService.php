<?php
declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SysAdminModel;
use App\Models\System\SysDepartmentModel;
use Illuminate\Support\Facades\DB;

/**
 * 部门管理服务层 - PHP8+ 现代化版本
 */
class DepartmentService
{
    public function __construct(
        protected SysDepartmentModel $deptModel,
        protected SysAdminModel $adminModel,
    ) {}
    
    /**
     * 获取部门树状列表（包含岗位）
     * @param array $data 查询条件
     * @return mixed
     */
    public function getTreeList(array $data = [])
    {
        $whereConditions = $this->deptModel->parseWhere($data);
        $orderConditions = $this->deptModel->parseOrder($data);
        $searchKeyword = $data['search'] ?? null;
        // 获取所有部门数据，with预加载部门和岗位
        $departments = $this->deptModel
            ->with(['creator', 'positions'])
            ->where($whereConditions)
            ->when($searchKeyword, function($query) use ($searchKeyword) {
                $query->whereMultiLike($searchKeyword);
            })
            ->orderBy($orderConditions['field'] ?? 'id', $orderConditions['direction'] ?? 'asc')
            ->get();
        
        if ($departments->isEmpty()) {
            return [];
        }
        $deptArray = $departments->toArray();
        return $this->deptModel->buildTree($deptArray);
    }
    
    /**
     * 根据ID获取部门详情
     * @param int $id 部门ID
     * @return mixed
     */
    public function getInfo(int $id)
    {
        // with预加载在最前面
        $dept = $this->deptModel
            ->with(['creator', 'updater', 'parent', 'positions'])
            ->find($id);
            
        if (!$dept) {
            paramError('部门不存在');
        }
        
        return $dept;
    }
    
    /**
     * 创建部门
     * @param array $data 部门数据
     * @return mixed
     */
    public function create(array $data)
    {
        // 开启事务
        DB::beginTransaction();
        
        try {
            $dept = $this->deptModel->create($data);
            
            DB::commit();
            return $dept;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 更新部门
     * @param int $id 部门ID
     * @param array $data 更新数据
     * @return mixed
     */
    public function update(int $id, array $data)
    {
        // 验证更新数据
        empty($data) && paramError('更新数据不能为空');
        
        $dept = $this->deptModel->findOrFail($id);
        
        // 防止将部门设置为自己的子部门（避免循环引用）
        if (isset($data['parent_id']) && $data['parent_id'] == $id) {
            paramError('不能将部门设置为自己的上级部门');
        }
        
        // 开启事务
        DB::beginTransaction();
        
        try {
            $dept->update($data);
            DB::commit();
            return $dept;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 批量删除部门 - 级联删除所有子部门
     * @param array $data 包含ids数组
     * @return int
     */
    public function batchDelete(array $data): int
    {
        $ids = $data['ids'] ?: paramError('部门ID不能为空');
        
        DB::beginTransaction();
        
        try {
            $deletedCount = 0;

            foreach ($ids as $id) {
                // 检查部门是否存在
                $dept = $this->deptModel->find($id);
                $dept ?: paramError("部门ID {$id} 不存在");
                
                // 递归获取部门及其所有子部门ID
                $deptIds = $this->getDeptAndChildrenIds($id);

                // 检查这些部门是否有关联的管理员
                $adminCount = $this->adminModel->whereIn('dept_id', $deptIds)->count();
                if ($adminCount > 0) {
                    paramError("部门存在关联的管理员，无法删除");
                }

                // 检查这些部门是否有关联的岗位
                $positionCount = $this->deptModel
                    ->whereIn('id', $deptIds)
                    ->withCount('positions')
                    ->get()
                    ->sum('positions_count');
                    
                if ($positionCount > 0) {
                    paramError("部门存在关联的岗位，无法删除");
                }

                // 删除部门（包括子部门）
                $deleted = $this->deptModel->whereIn('id', $deptIds)->delete();
                $deletedCount += $deleted;
            }
            DB::commit();
            return $deletedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 获取部门及其所有子部门ID
     */
    private function getDeptAndChildrenIds(int $deptId): array
    {
        $ids = [$deptId];
        $children = $this->deptModel->where('parent_id', $deptId)->pluck('id')->toArray();
        
        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getDeptAndChildrenIds($childId));
        }
        
        return $ids;
    }

}