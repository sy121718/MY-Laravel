<?php
declare(strict_types=1);

namespace App\Service\Config;

use App\Models\Config\SysConfigModel;

class GetByGroupKey
{
    public function __construct(
        protected SysConfigModel $configModel
    ) {}

    /**
     * 根据分组键名获取配置
     * @param string $groupKey 分组键名
     * @return array|null
     */
    public function handle(string $groupKey): ?array
    {
        $result = $this->configModel
            ->where('group_key', $groupKey)
            ->where('status', 1)
            ->first();

        return $result ? $result->toArray() : null;
    }
}
