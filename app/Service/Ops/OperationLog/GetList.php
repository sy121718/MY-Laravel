<?php
declare(strict_types=1);

namespace App\Service\Ops\OperationLog;

use App\Models\Log\SysOperationLogsModel;

/**
 * 获取操作日志列表
 *
 * 负责分页查询操作日志列表，支持多条件筛选和排序
 *
 * @package App\Service\Ops\OperationLog
 */
class GetList
{
    public function __construct(
        protected SysOperationLogsModel $operationLogModel
    ) {}

    /**
     * 获取操作日志分页列表
     *
     * @param array $data 查询参数
     * @return mixed 分页结果
     */
    public function handle(array $data)
    {
        $search = $data['search'] ?? null;
        $query = $this->operationLogModel
            ->with(['admin:id,username,name', 'menu:id,menu_name', 'creator:id,username']);

        // 处理 result 参数的映射 (success/error -> 1/0)，从 data 中移除避免被 filter 再次处理
        $resultValue = null;
        if (isset($data['result'])) {
            $resultValue = $data['result'] === 'success' ? 1 : 0;
            unset($data['result']); // 移除原始 result 参数，避免 filter 处理字符串值
        }

        return $query
            ->when($resultValue !== null, fn($q) => $q->where('result', $resultValue))
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->operationLogModel->getSearchableFields(), 'like', "%{$search}%"))
            ->when(isset($data['date_from']), fn($q) => $q->where('create_time', '>=', strtotime($data['date_from'] . ' 00:00:00') * 1000))
            ->when(isset($data['date_to']), fn($q) => $q->where('create_time', '<=', strtotime($data['date_to'] . ' 23:59:59') * 1000))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}
