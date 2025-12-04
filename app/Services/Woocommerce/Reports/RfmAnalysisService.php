<?php
declare(strict_types=1);

namespace App\Services\Woocommerce\Reports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;

class RfmAnalysisService extends BaseCustomerAnalysisService
{
    private const FREQUENCY_WINDOW_MONTHS = 6;

    private const RECENCY_SEGMENTS = [
        ['key' => 'r5', 'label' => 'R=5 · 0-30天', 'min' => 0, 'max' => 30, 'score' => 5],
        ['key' => 'r4', 'label' => 'R=4 · 31-60天', 'min' => 31, 'max' => 60, 'score' => 4],
        ['key' => 'r3', 'label' => 'R=3 · 61-90天', 'min' => 61, 'max' => 90, 'score' => 3],
        ['key' => 'r2', 'label' => 'R=2 · 91-180天', 'min' => 91, 'max' => 180, 'score' => 2],
        ['key' => 'r1', 'label' => 'R=1 · 180天以上', 'min' => 181, 'max' => PHP_INT_MAX, 'score' => 1],
    ];

    private const FREQUENCY_SEGMENTS = [
        ['key' => 'f5', 'label' => 'F=5 · ≥6次', 'min' => 6, 'max' => PHP_INT_MAX, 'score' => 5],
        ['key' => 'f4', 'label' => 'F=4 · 4-5次', 'min' => 4, 'max' => 5, 'score' => 4],
        ['key' => 'f3', 'label' => 'F=3 · 2-3次', 'min' => 2, 'max' => 3, 'score' => 3],
        ['key' => 'f2', 'label' => 'F=2 · 1次', 'min' => 1, 'max' => 1, 'score' => 2],
        ['key' => 'f1', 'label' => 'F=1 · 0次', 'min' => 0, 'max' => 0, 'score' => 1],
    ];

    private const MONETARY_SEGMENTS = [
        ['key' => 'm5', 'label' => 'M=5 · ≥300', 'min' => 300, 'max' => 999999999, 'score' => 5],
        ['key' => 'm4', 'label' => 'M=4 · 180-299', 'min' => 180, 'max' => 299.99, 'score' => 4],
        ['key' => 'm3', 'label' => 'M=3 · 130-179', 'min' => 130, 'max' => 179.99, 'score' => 3],
        ['key' => 'm2', 'label' => 'M=2 · 80-129', 'min' => 80, 'max' => 129.99, 'score' => 2],
        ['key' => 'm1', 'label' => 'M=1 · <80', 'min' => 0, 'max' => 79.99, 'score' => 1],
    ];

    public function analyze(array $param): array
    {
        $params = $this->normalizeParams($param);
        if (!empty($params['zoom'])) {
            if ($zoomRange = $this->resolveZoomRange($params['zoom'])) {
                $params['start_date'] = $zoomRange['start_date'];
                $params['end_date'] = $zoomRange['end_date'];
            }
        }
        $filters = $this->parseFilters($param);
        [$windowStart, $windowEnd] = $this->resolveWindow($params['start_date'], $params['end_date']);

        $perPage = max(1, (int)($param['per_page'] ?? $param['limit'] ?? 20));
        $page = max(1, (int)($param['page'] ?? 1));
        $siteId = $params['site_id'] ? (int) $params['site_id'] : null;

        Log::info('RfmAnalysisService 开始分析', [
            'site_id' => $siteId,
            'window_start' => $windowStart->toDateString(),
            'window_end' => $windowEnd->toDateString(),
            'frequency_window_months' => self::FREQUENCY_WINDOW_MONTHS,
            'page' => $page,
            'per_page' => $perPage,
        ]);

        $customers = $this->loadCustomersWithOrders(
            $siteId,
            $params['start_date'],
            $params['end_date']
        );

        if ($customers->isEmpty()) {
            return $this->emptyResult($windowStart, $windowEnd, $perPage, ['vip' => 0, 'potential' => 0, 'low_value' => 0]);
        }

        $customerConditions = [];
        $dimensionStats = $this->initDimensionStats();
        $segmentCounts = ['vip' => 0, 'potential' => 0, 'low_value' => 0];
        $totalOrders = 0;
        $totalSales = 0.0;

        foreach ($customers as $customer) {
            $customerOrders = $customer->orders ?? collect();
            if ($customerOrders->isEmpty()) {
                continue;
            }

            $lastOrderDate = $customerOrders->max('date_created');
            if (!$lastOrderDate) {
                continue;
            }

            $lastOrderCarbon = Carbon::parse($lastOrderDate);
            $recencyDays = (int) floor($lastOrderCarbon->floatDiffInDays($windowEnd));
            $recencyMatch = $this->matchSegment($recencyDays, self::RECENCY_SEGMENTS);

            $windowOrders = $this->filterOrdersByPeriod(
                $customerOrders,
                $windowStart->toDateString(),
                $windowEnd->toDateString()
            );
            $frequency = $windowOrders->count();
            $monetary = $this->calculateOrdersRevenue($windowOrders);

            $frequencyMatch = $this->matchSegment($frequency, self::FREQUENCY_SEGMENTS);
            $monetaryMatch = $this->matchSegment($monetary, self::MONETARY_SEGMENTS);

            $dimensionKeys = [
                'recency' => $recencyMatch['key'],
                'frequency' => $frequencyMatch['key'],
                'monetary' => $monetaryMatch['key'],
            ];

            $recencyScore = $recencyMatch['score'];
            $frequencyScore = $frequencyMatch['score'];
            $monetaryScore = $monetaryMatch['score'];
            $totalScore = $recencyScore + $frequencyScore + $monetaryScore;
            $segment = $this->classifySegment($totalScore);

            $customerConditions[$customer->id] = [
                'customer' => $customer,
                'dimension_keys' => $dimensionKeys,
                'recency_score' => $recencyScore,
                'frequency_score' => $frequencyScore,
                'monetary_score' => $monetaryScore,
                'total_score' => $totalScore,
                'segment' => $segment,
                'frequency' => $frequency,
                'monetary' => $monetary,
                'recency_days' => $recencyDays,
                'last_order_date' => $lastOrderCarbon->toDateString(),
            ];

            $totalOrders += $frequency;
            $totalSales += $monetary;
        }

        // 先统计所有客户的segment分布（不受筛选影响，只受时间和site_id影响）
        foreach ($customerConditions as $condition) {
            $segmentCounts[$condition['segment']]++;
        }

        $filteredCustomerIds = array_filter(
            array_keys($customerConditions),
            fn($id) => $this->passesFilters($customerConditions[$id], $filters)
        );

        if (empty($filteredCustomerIds)) {
            return $this->emptyResult($windowStart, $windowEnd, $perPage, ['vip' => 0, 'potential' => 0, 'low_value' => 0]);
        }

        usort($filteredCustomerIds, fn($a, $b) =>
            $customerConditions[$b]['total_score'] <=> $customerConditions[$a]['total_score']
        );

        $paginatedIds = array_slice($filteredCustomerIds, ($page - 1) * $perPage, $perPage);

        $records = [];
        foreach ($paginatedIds as $customerId) {
            $condition = $customerConditions[$customerId];
            $customer = $condition['customer'];

            $records[] = [
                'customer_id' => $customer->id,
                'name' => trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')) ?: ($customer->first_name ?? ''),
                'email' => $customer->email,
                'phone' => $customer->phone ?? $customer->billing_phone ?? null,
                'country' => $customer->country ?? $customer->billing_country ?? null,
                'city' => $customer->city ?? $customer->billing_city ?? null,
                'order_count' => $condition['frequency'],
                'revenue' => round($condition['monetary'], 2),
                'avg_order_value' => $condition['frequency'] > 0 ? round($condition['monetary'] / $condition['frequency'], 2) : 0.0,
                'recency_days' => $condition['recency_days'],
                'segments' => $condition['dimension_keys'],
                'scores' => [
                    'recency' => $condition['recency_score'],
                    'frequency' => $condition['frequency_score'],
                    'monetary' => $condition['monetary_score'],
                    'total' => $condition['total_score'],
                ],
                'segment' => $condition['segment'],
                'last_order_date' => $condition['last_order_date'],
            ];

            $this->updateDimensionStats($dimensionStats['recency'], $condition['dimension_keys']['recency'], $condition['frequency'], $condition['monetary']);
            $this->updateDimensionStats($dimensionStats['frequency'], $condition['dimension_keys']['frequency'], $condition['frequency'], $condition['monetary']);
            $this->updateDimensionStats($dimensionStats['monetary'], $condition['dimension_keys']['monetary'], $condition['frequency'], $condition['monetary']);
        }

        $totalFilteredCustomers = count($filteredCustomerIds);
        $summary = [
            'total_customers' => $totalFilteredCustomers,
            'customer_count' => count($records),
            'avg_customer_value' => $totalFilteredCustomers > 0 ? round($totalSales / $totalFilteredCustomers, 2) : 0.0,
            'order_count' => $totalOrders,
            'sales_amount' => round($totalSales, 2),
            'avg_purchase_frequency' => $totalFilteredCustomers > 0 ? round($totalOrders / $totalFilteredCustomers, 2) : 0.0,
        ];

        $dimensions = [
            'recency' => [
                'label' => 'Recency ',
                'groups' => $this->finalizeDimensionGroups($dimensionStats['recency']),
            ],
            'frequency' => [
                'label' => 'Frequency',
                'groups' => $this->finalizeDimensionGroups($dimensionStats['frequency']),
            ],
            'monetary' => [
                'label' => 'Monetary ',
                'groups' => $this->finalizeDimensionGroups($dimensionStats['monetary']),
            ],
        ];

        $paginator = new LengthAwarePaginator(
            $records,
            $totalFilteredCustomers,
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );

        $pagination = $paginator->toArray();
        $pagination['list'] = $pagination['data'] ?? [];
        unset($pagination['data']);

        $result = array_merge([
            'period' => [
                'window_start' => $windowStart->toDateString(),
                'window_end' => $windowEnd->toDateString(),
                'frequency_window_months' => self::FREQUENCY_WINDOW_MONTHS,
            ],
            'summary' => $summary,
            'dimensions' => $dimensions,
            'dimension_options' => $this->buildDimensionOptions(),
            'segment_pie' => $this->buildSegmentPie($segmentCounts),
        ], $pagination);

        Log::info('RfmAnalysisService 分析完成', [
            'summary' => $summary,
            'segment_pie' => $result['segment_pie'],
            'page' => $page,
            'total_pages' => $paginator->lastPage(),
        ]);

        return $result;
    }

    private function normalizeParams(array $param): array
    {
        return [
            'site_id' => $param['site_id'] ?? null,
            'start_date' => $param['start_date'] ?? null,
            'end_date' => $param['end_date'] ?? null,
            'group_by' => $param['group_by'] ?? 'month',
            'zoom' => $param['zoom'] ?? null,
        ];
    }

    private function resolveWindow(?string $startDate, ?string $endDate): array
    {
        $windowEnd = $endDate ? Carbon::parse($endDate)->endOfDay() : Carbon::now()->endOfDay();
        $windowStart = $startDate
            ? Carbon::parse($startDate)->startOfDay()
            : Carbon::now()->subMonths(self::FREQUENCY_WINDOW_MONTHS)->startOfDay();

        if ($windowStart->gt($windowEnd)) {
            [$windowStart, $windowEnd] = [$windowEnd->copy()->subMonths(self::FREQUENCY_WINDOW_MONTHS)->startOfDay(), $windowStart];
        }

        return [$windowStart, $windowEnd];
    }

    private function matchSegment(float $value, array $segments): array
    {
        foreach ($segments as $segment) {
            if ($value >= $segment['min'] && $value <= $segment['max']) {
                return $segment;
            }
        }

        $fallback = end($segments);
        return $fallback ?: ['key' => 'unknown', 'score' => 1, 'label' => '未知', 'min' => 0, 'max' => 0];
    }

    private function classifySegment(int $score): string
    {
        return match (true) {
            $score >= 12 => 'vip',
            $score >= 8 => 'potential',
            default => 'low_value',
        };
    }

    private function initDimensionStats(): array
    {
        return [
            'recency' => $this->initDimensionGroups(self::RECENCY_SEGMENTS),
            'frequency' => $this->initDimensionGroups(self::FREQUENCY_SEGMENTS),
            'monetary' => $this->initDimensionGroups(self::MONETARY_SEGMENTS),
        ];
    }

    private function initDimensionGroups(array $segments): array
    {
        $groups = [];
        foreach ($segments as $segment) {
            $groups[$segment['key']] = [
                'key' => $segment['key'],
                'label' => $segment['label'],
                'score' => $segment['score'],
                'customer_count' => 0,
                'order_count' => 0,
                'sales_amount' => 0.0,
            ];
        }
        return $groups;
    }

    private function updateDimensionStats(array &$groups, string $segmentKey, int $orders, float $sales): void
    {
        if (!isset($groups[$segmentKey])) {
            return;
        }

        $groups[$segmentKey]['customer_count']++;
        $groups[$segmentKey]['order_count'] += $orders;
        $groups[$segmentKey]['sales_amount'] += $sales;
    }

    private function finalizeDimensionGroups(array $groups): array
    {
        return array_map(function ($group) {
            $customerCount = $group['customer_count'];
            $orderCount = $group['order_count'];
            $salesAmount = round($group['sales_amount'], 2);

            return [
                'key' => $group['key'],
                'label' => $group['label'],
                'score' => $group['score'],
                'customer_count' => $customerCount,
                'customer_avg_value' => $customerCount > 0 ? round($salesAmount / $customerCount, 2) : 0.0,
                'order_count' => $orderCount,
                'sales_amount' => $salesAmount,
                'avg_purchase_frequency' => $customerCount > 0 ? round($orderCount / $customerCount, 2) : 0.0,
            ];
        }, array_values($groups));
    }

    private function buildSegmentPie(array $segmentCounts): array
    {
        return [
            ['key' => 'vip', 'label' => 'VIP 用户', 'score_range' => '12-15', 'value' => $segmentCounts['vip']],
            ['key' => 'potential', 'label' => '潜力用户', 'score_range' => '8-11', 'value' => $segmentCounts['potential']],
            ['key' => 'low_value', 'label' => '低价值用户', 'score_range' => '3-7', 'value' => $segmentCounts['low_value']],
        ];
    }

    private function emptyResult(Carbon $windowStart, Carbon $windowEnd, int $perPage, array $segmentCounts = ['vip' => 0, 'potential' => 0, 'low_value' => 0]): array
    {
        $dimensions = [
            'recency' => ['label' => 'Recency (最近一次购买)', 'groups' => $this->finalizeDimensionGroups($this->initDimensionGroups(self::RECENCY_SEGMENTS))],
            'frequency' => ['label' => 'Frequency (购买频率)', 'groups' => $this->finalizeDimensionGroups($this->initDimensionGroups(self::FREQUENCY_SEGMENTS))],
            'monetary' => ['label' => 'Monetary (消费金额)', 'groups' => $this->finalizeDimensionGroups($this->initDimensionGroups(self::MONETARY_SEGMENTS))],
        ];

        $emptyPaginator = new LengthAwarePaginator([], 0, $perPage, 1, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);

        $pagination = $emptyPaginator->toArray();
        $pagination['list'] = $pagination['data'] ?? [];
        unset($pagination['data']);

        return array_merge([
            'period' => [
                'window_start' => $windowStart->toDateString(),
                'window_end' => $windowEnd->toDateString(),
                'frequency_window_months' => self::FREQUENCY_WINDOW_MONTHS,
            ],
            'summary' => [
                'total_customers' => 0,
                'customer_count' => 0,
                'avg_customer_value' => 0.0,
                'order_count' => 0,
                'sales_amount' => 0.0,
                'avg_purchase_frequency' => 0.0,
            ],
            'dimensions' => $dimensions,
            'dimension_options' => $this->buildDimensionOptions(),
            'segment_pie' => $this->buildSegmentPie($segmentCounts),
        ], $pagination);
    }

    private function buildDimensionOptions(): array
    {
        $mapSegment = fn(array $segment) => [
            'key' => $segment['key'],
            'label' => $segment['label'],
            'score' => $segment['score'],
            'range' => [
                'min' => $segment['min'],
                'max' => $segment['max'],
            ],
        ];

        return [
            'recency' => array_map($mapSegment, self::RECENCY_SEGMENTS),
            'frequency' => array_map($mapSegment, self::FREQUENCY_SEGMENTS),
            'monetary' => array_map($mapSegment, self::MONETARY_SEGMENTS),
        ];
    }

    private function resolveZoomRange(?string $zoom): ?array
    {
        if (empty($zoom)) {
            return null;
        }

        $zoom = strtolower($zoom);
        $now = Carbon::now();

        return match ($zoom) {
            'today' => [
                'start_date' => $now->copy()->startOfDay()->toDateString(),
                'end_date' => $now->copy()->endOfDay()->toDateString(),
            ],
            'yesterday' => [
                'start_date' => $now->copy()->subDay()->startOfDay()->toDateString(),
                'end_date' => $now->copy()->subDay()->endOfDay()->toDateString(),
            ],
            'week' => [
                'start_date' => $now->copy()->startOfWeek()->toDateString(),
                'end_date' => $now->copy()->endOfWeek()->toDateString(),
            ],
            'month' => [
                'start_date' => $now->copy()->startOfMonth()->toDateString(),
                'end_date' => $now->copy()->endOfMonth()->toDateString(),
            ],
            'year' => [
                'start_date' => $now->copy()->startOfYear()->toDateString(),
                'end_date' => $now->copy()->endOfYear()->toDateString(),
            ],
            default => null,
        };
    }

    private function parseFilters(array $param): array
    {
        return [
            'recency' => $this->normalizeFilter($param['recency_segments'] ?? $param['recency_filter'] ?? []),
            'frequency' => $this->normalizeFilter($param['frequency_segments'] ?? $param['frequency_filter'] ?? []),
            'monetary' => $this->normalizeFilter($param['monetary_segments'] ?? $param['monetary_filter'] ?? []),
            'segment' => $this->normalizeFilter($param['segment_segments'] ?? $param['segment_filter'] ?? $param['segments'] ?? []),
        ];
    }

    private function normalizeFilter(array|string $value): array
    {
        if (is_string($value)) {
            $value = array_filter(array_map('trim', explode(',', $value)));
        }

        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map('strval', $value)));
    }

    private function passesFilters(array $customerCondition, array $filters): bool
    {
        $dimensionKeys = $customerCondition['dimension_keys'];
        $segment = $customerCondition['segment'] ?? null;

        foreach ($filters as $dimension => $allowed) {
            if (empty($allowed)) {
                continue;
            }

            // 处理 segment 筛选
            if ($dimension === 'segment') {
                if (empty($segment) || !in_array($segment, $allowed, true)) {
                    return false;
                }
                continue;
            }
            // 处理其他维度筛选（recency, frequency, monetary）
            if (empty($dimensionKeys[$dimension]) || !in_array($dimensionKeys[$dimension], $allowed, true)) {
                return false;
            }
        }

        return true;
    }
}
