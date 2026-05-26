<?php
declare(strict_types=1);

namespace App\Service\Dict;

use App\Models\Dict\SysDictModel;

/**
 * 更新字典
 */
class Update
{
    public function __construct(
        protected SysDictModel $dictModel
    ) {}

    public function handle(int $id, array $data): array
    {
        $dict = $this->dictModel->find($id);
        !$dict && paramError('字典不存在');

        if (!empty($data['dict_code']) && $data['dict_code'] !== $dict->dict_code) {
            $this->dictModel->where('dict_code', $data['dict_code'])
                ->where('id', '!=', $id)
                ->exists() && paramError('字典编码已存在');
        }

        $updateData = array_filter([
            'dict_name' => $data['dict_name'] ?? null,
            'dict_code' => $data['dict_code'] ?? null,
            'dict_type' => $data['dict_type'] ?? null,
            'status' => $data['status'] ?? null,
            'update_time' => now(),
        ], function($value) {
            return $value !== null;
        });

        $dict->update($updateData);

        return $dict->toArray();
    }
}
