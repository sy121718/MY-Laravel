<?php
declare(strict_types=1);

namespace App\Service\IpBlacklist;

use App\Models\IpBlacklist\IpBlacklistModel;
use App\Service\IpBlacklist\Dto\QueryListDto;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * 获取 IP 拉黑列表
 *
 * 负责查询和分页返回 IP 拉黑记录
 */
class GetList
{
    public function __construct(
        protected IpBlacklistModel $model
    ) {}

    /**
     * 获取 IP 拉黑列表
     *
     * @param QueryListDto $dto 查询条件
     * @return LengthAwarePaginator 分页数据
     */
    public function handle(QueryListDto $dto): LengthAwarePaginator
    {
        $query = $this->model->newQuery();

        // IP 地址模糊查询
        $query->when($dto->ipAddress, fn($q) => $q->where('ip_address', 'like', "%{$dto->ipAddress}%"));

        // 错误类型精确查询
        $query->when($dto->errorType !== null, fn($q) => $q->where('error_type', $dto->errorType));

        // 状态精确查询
        $query->when($dto->status !== null, fn($q) => $q->where('status', $dto->status));

        // 日期范围查询
        $query->when($dto->startDate, fn($q) => $q->where('banned_at', '>=', $dto->startDate));
        $query->when($dto->endDate, fn($q) => $q->where('banned_at', '<=', $dto->endDate));

        // 默认按拉黑时间倒序
        $query->orderByDesc('banned_at');

        // 加载关联数据
        $query->with('operator:id,username');

        $paginator = $query->paginate($dto->limit, ['*'], 'page', $dto->page);

        // 转换为前端字段格式
        $paginator->through(function ($item) {
            return QueryListDto::dbToFront($item->toArray());
        });

        return $paginator;
    }
}
