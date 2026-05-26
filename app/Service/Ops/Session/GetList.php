<?php
declare(strict_types=1);

namespace App\Service\Ops\Session;

use App\Models\Admin\SysAdminSessionsModel;

/**
 * 获取会话列表
 *
 * 负责分页查询管理员会话列表，支持按用户名筛选
 *
 * @package App\Service\Ops\Session
 */
class GetList
{
    public function __construct(
        protected SysAdminSessionsModel $sessionModel
    ) {}

    /**
     * 获取会话分页列表
     *
     * @param array $data 查询参数，包含：
     *                    - page: 页码（默认1）
     *                    - limit: 每页数量（默认10）
     *                    - username: 用户名模糊搜索（可选）
     * @return mixed 分页结果
     */
    public function handle(array $data)
    {
        return $this->sessionModel
            ->with(['admin'])
            ->where('status', 1)
            ->when($data['username'] ?? null, fn($q, $v) =>
                $q->whereHas('admin', fn($subQ) => $subQ->where('username', 'like', "%{$v}%"))
            )
            ->orderBy('last_active_time', 'desc')
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}
