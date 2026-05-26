<?php
declare(strict_types=1);

namespace App\Service\Config;

use App\Models\Config\SysConfigModel;
use Illuminate\Support\Facades\Cache;

class Get
{
    public function __construct(
        protected SysConfigModel $configModel
    ) {}

    /**
     * 获取配置值（业务代码中使用）
     * @param string $groupKey 分组键名
     * @param string|null $configKey 配置项键名（不传则返回整个分组）
     * @param mixed $default 默认值
     * @return mixed
     */
    public function handle(string $groupKey, ?string $configKey = null, mixed $default = null): mixed
    {
        $cacheKey = "config:{$groupKey}";

        $config = Cache::remember($cacheKey, 3600, function() use ($groupKey) {
            return $this->configModel
                ->where('group_key', $groupKey)
                ->where('status', 1)
                ->first();
        });

        if (!$config) {
            return $default;
        }

        // 不指定 configKey，返回整个配置
        if ($configKey === null) {
            return $config->config_data;
        }

        // 返回指定的配置项
        // config_data 应该是 array (attribute casting in model)
        return $config->config_data[$configKey] ?? $default;
    }
}
