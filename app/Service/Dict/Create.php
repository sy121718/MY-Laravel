<?php
declare(strict_types=1);

namespace App\Service\Dict;

use App\Models\Dict\SysDictModel;

/**
 * 创建字典
 */
class Create
{
    public function __construct(
        protected SysDictModel $dictModel
    ) {}

    public function handle(array $data): array
    {
        $dictName = $data['dict_name'] ?? '';
        $dictCode = $data['dict_code'] ?? '';

        empty($dictName) && paramError('字典名称不能为空');
        empty($dictCode) && paramError('字典编码不能为空');

        $this->dictModel->where('dict_code', $dictCode)->exists()
            && paramError('字典编码已存在');

        $dict = $this->dictModel->create([
            'dict_name' => $data['dict_name'],
            'dict_code' => $data['dict_code'],
            'dict_type' => $data['dict_type'] ?? 'default',
            'status' => $data['status'] ?? 1,
            'create_time' => now(),
        ]);

        return ['id' => $dict->id, 'dict_code' => $dictCode];
    }
}
