<?php
declare(strict_types=1);

namespace App\Service\Dict;

use App\Models\Dict\SysDictModel;

/**
 * 删除字典
 */
class Delete
{
    public function __construct(
        protected SysDictModel $dictModel
    ) {}

    public function handle(int $id): bool
    {
        $dict = $this->dictModel->find($id);
        !$dict && paramError('字典不存在');

        $dict->delete();

        return true;
    }
}
