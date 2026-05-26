<?php
declare(strict_types=1);

namespace App\Service\Ops\LoginLog;

use App\Models\Log\SysLoginLogModel;

/**
 * 获取登录日志列表
 *
 * 负责分页查询登录日志列表，支持多条件筛选和排序
 *
 * @package App\Service\Ops\LoginLog
 */
class GetList
{
    public function __construct(
        protected SysLoginLogModel $loginLogModel
    ) {}

    /**
     * 获取登录日志分页列表
     *
     * @param array $data 查询参数
     * @return mixed 分页结果
     */
    public function handle(array $data)
    {
        $search = $data['search'] ?? null;

        return $this->loginLogModel
            ->with(['admin:id,username,name'])
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->loginLogModel->getSearchableFields(), 'like', "%{$search}%"))
            ->when(isset($data['date_from']), fn($q) => $q->where('login_time', '>=', strtotime($data['date_from'] . ' 00:00:00') * 1000))
            ->when(isset($data['date_to']), fn($q) => $q->where('login_time', '<=', strtotime($data['date_to'] . ' 23:59:59') * 1000))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}
