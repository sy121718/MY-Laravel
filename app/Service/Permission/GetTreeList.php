<?php
declare(strict_types=1);

namespace App\Service\Permission;

use App\Models\Permission\SysPermissionDictModel;

/**
 * 获取权限树形列表
 *
 * 获取权限字典的树形结构列表
 * 支持按名称、编码、状态筛选
 *
 * @package App\Service\Permission
 */
class GetTreeList
{
    public function __construct(
        protected SysPermissionDictModel $permissionModel
    ) {}

    /**
     * 获取权限字典树状列表
     *
     * @param array $data 查询参数，包含：
     *                    - perm_name: 权限名称模糊搜索
     *                    - perm_code: 权限编码模糊搜索
     *                    - status: 状态筛选（0或1）
     *                    - search: 全文搜索（名称、编码、API路径）
     *                    - sort_field: 排序字段（默认id）
     *                    - sort_direction: 排序方向（默认asc）
     * @return array 树形结构的权限列表
     */
    public function handle(array $data = []): array
    {
        $search = $data['search'] ?? null;
        $permName = $data['perm_name'] ?? null;
        $permCode = $data['perm_code'] ?? null;

        $permissions = $this->permissionModel
            ->filter($data)
            ->when($permName, fn($q) => $q->where('perm_name', 'like', "%{$permName}%"))
            ->when($permCode, fn($q) => $q->where('perm_code', 'like', "%{$permCode}%"))
            ->when($search, fn($q) => $q->whereAny($this->permissionModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->get();

        return $permissions->isEmpty() ? [] : $this->permissionModel->buildTree($permissions->toArray());
    }
}
