<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use Illuminate\Support\Facades\DB;

/**
 * 获取通知统计信息
 */
class GetStatistics
{
    public function __construct(
        protected NoticeModel $noticeModel
    ) {}

    public function handle(array $data): array
    {
        $startDate = $data['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $data['end_date'] ?? date('Y-m-d');
        
        $startTime = strtotime($startDate) * 1000;
        $endTime = strtotime($endDate . ' 23:59:59') * 1000;
        
        // 按类型统计
        $typeStats = $this->noticeModel
            ->whereBetween('created_at', [date('Y-m-d H:i:s', $startTime / 1000), date('Y-m-d H:i:s', $endTime / 1000)])
            ->select('notice_type', DB::raw('count(*) as count'))
            ->groupBy('notice_type')
            ->get()
            ->toArray();
        
        // 按状态统计
        $statusStats = $this->noticeModel
            ->whereBetween('created_at', [date('Y-m-d H:i:s', $startTime / 1000), date('Y-m-d H:i:s', $endTime / 1000)])
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->toArray();
        
        // 总阅读量
        $totalReadCount = $this->noticeModel
            ->whereBetween('created_at', [date('Y-m-d H:i:s', $startTime / 1000), date('Y-m-d H:i:s', $endTime / 1000)])
            ->sum('read_count');
        
        return [
            'type_stats' => $typeStats,
            'status_stats' => $statusStats,
            'total_read_count' => $totalReadCount,
            'date_range' => ['start_date' => $startDate, 'end_date' => $endDate]
        ];
    }
}
