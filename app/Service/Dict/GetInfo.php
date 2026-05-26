<?php
declare(strict_types=1);

namespace App\Service\Dict;

use App\Models\Dict\SysDictModel;

/**
 * 获取字典详情
 */
class GetInfo
{
    public function __construct(
        protected SysDictModel $dictModel
    ) {}

    public function handle(int $id): array
    {
        $dict = $this->dictModel
            ->with(['items'])
            ->find($id);

        !$dict && paramError('字典不存在');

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
