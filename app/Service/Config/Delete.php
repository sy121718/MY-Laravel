<?php
declare(strict_types=1);

namespace App\Service\Config;

use App\Models\Config\SysConfigModel;
use App\Service\Log\RecordOperation;
use App\Service\Traits\CheckOwnership;

/**
 * 删除配置
 */
class Delete
{
    use CheckOwnership;

    public function __construct(
        protected SysConfigModel $configModel
    ) {}

    /**
     * 删除配置
     * @param int $id
     * @return bool
     */
    public function handle(int $id): bool
    {
        $config = $this->configModel->find($id);
        !$config && paramError('配置不存在');

        // 所有权验证：只有超级管理员或配置创建者可以删除
        $this->checkOwnership($config, 'create_by');

        $deletedData = $config->toArray();

        $config->delete();

        // 记录操作日志
        RecordOperation::success(
            '删除系统配置',
            ['id' => $id, 'deleted_data' => $deletedData],
            ['id' => $id]
        );

        return true;
    }
}
