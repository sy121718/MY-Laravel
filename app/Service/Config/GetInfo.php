<?php
declare(strict_types=1);

namespace App\Service\Config;

use App\Models\Config\SysConfigModel;

/**
 * 获取配置详情
 */
class GetInfo
{
    public function __construct(
        protected SysConfigModel $configModel
    ) {}

    /**
     * 获取配置详情
     * @param int $id
     * @return array
     */
    public function handle(int $id): array
    {
        $config = $this->configModel->find($id);
        !$config && paramError('配置不存在');

        return $config->toArray();
    }
}
