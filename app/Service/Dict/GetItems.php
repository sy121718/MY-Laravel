<?php
declare(strict_types=1);

namespace App\Service\Dict;

use App\Models\Dict\SysDictItemModel;

/**
 * 获取字典项列表
 */
class GetItems
{
    public function __construct(
        protected SysDictItemModel $dictItemModel
    ) {}

    public function handle(int $dictId): array
    {
        $items = $this->dictItemModel
            ->where('dict_id', $dictId)
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return $items->map(function($item) {
            return [
                'id' => $item->id,
                'item_label' => $item->item_label,
                'item_value' => $item->item_value,
                'sort_order' => $item->sort_order,
            ];
        })->toArray();
    }
}
