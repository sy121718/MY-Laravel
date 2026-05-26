<?php
declare(strict_types=1);

namespace App\Service\Dict;

use App\Models\Dict\SysDictModel;

/**
 * 获取字典列表（树形结构）
 */
class GetTreeList
{
    public function __construct(
        protected SysDictModel $dictModel
    ) {}

    public function handle(array $data): array
    {
        $search = $data['search'] ?? null;
        $dictType = $data['dict_type'] ?? null;
        $groupByType = $data['group_by_type'] ?? false;

        $query = $this->dictModel
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->dictModel->getSearchableFields(), 'like', "%{$search}%"))
            ->when($dictType !== null, fn($q) => $q->where('dict_type', $dictType))
            ->with(['items' => fn($q) => $q->where('status', 1)
                ->orderBy('sort_order')->orderBy('id')])
            ->sort($data);

        $dicts = $query->get();

        // 按类型分组
        if ($groupByType) {
            $grouped = [];
            foreach ($dicts as $dict) {
                $type = $dict->dict_type ?? 'default';
                if (!isset($grouped[$type])) {
                    $grouped[$type] = [
                        'type' => $type,
                        'dicts' => [],
                    ];
                }
                $grouped[$type]['dicts'][] = $this->formatDict($dict);
            }
            return array_values($grouped);
        }

        return $dicts->map(function($dict) {
            return $this->formatDict($dict);
        })->toArray();
    }

    private function formatDict($dict): array
    {
        return [
            'id' => $dict->id,
            'dict_name' => $dict->dict_name,
            'dict_code' => $dict->dict_code,
            'dict_type' => $dict->dict_type ?? 'default',
            'status' => $dict->status,
            'create_time' => $dict->create_time?->format('Y-m-d H:i:s'),
            'items' => $dict->items->map(function($item) {
                return [
                    'id' => $item->id,
                    'item_label' => $item->item_label,
                    'item_value' => $item->item_value,
                    'sort_order' => $item->sort_order,
                    'status' => $item->status,
                ];
            })->toArray(),
        ];
    }
}
