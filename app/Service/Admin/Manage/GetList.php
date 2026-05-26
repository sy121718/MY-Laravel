<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;

/**
 * 获取管理员列表
 *
 * 负责分页查询管理员列表，支持：
 * - 关键词搜索（用户名、昵称、邮箱）
 * - 状态筛选
 * - 排序
 *
 * @package App\Service\Admin\Manage
 */
class GetList
{
    public function __construct(
        protected SysAdminModel $adminModel
    ) {}

    /**
     * 获取管理员分页列表
     *
     * @param array $data 查询参数，包含：
     *                    - page: 页码（默认1）
     *                    - limit: 每页数量（默认10）
     *                    - search: 搜索关键词
     *                    - status: 状态筛选（0或1）
     *                    - sort_field: 排序字段（默认id）
     *                    - sort_direction: 排序方向（默认desc）
     * @return mixed 分页结果
     */
    public function handle(array $data): mixed
    {
        $search = $data['search'] ?? null;

        return $this->adminModel
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->adminModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}