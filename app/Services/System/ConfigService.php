<?php
declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SysConfigModel;
use Illuminate\Support\Facades\DB;

/**
 * 系统配置服务层
 */
class ConfigService
{
    public function __construct(
        protected SysConfigModel $configModel,
    ) {}

    /**
     * 获取所有配置分组
     * @return mixed
     */
    public function getList()
    {
        return $this->configModel
            ->remember(1800)  // 缓存30分钟
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * 根据分组键名获取配置
     * @param string $groupKey 分组键名
     * @return mixed
     */
    public function getByGroupKey(string $groupKey)
    {
        return $this->configModel
            ->remember(3600)  // 缓存1小时
            ->where('group_key', $groupKey)
            ->where('status', 1)
            ->first() ?: paramError('配置分组不存在');
    }

    /**
     * 更新配置（更新 config_data JSON）
     * @param string $groupKey 分组键名
     * @param array $configData 配置数据
     * @return mixed
     */
    public function updateByGroupKey(string $groupKey, array $configData)
    {
        DB::beginTransaction();
        try {
            $config = $this->configModel
                ->where('group_key', $groupKey)
                ->firstOrFail();

            $config->config_data = $configData;
            $config->save();

            DB::commit();
            return $config;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 获取配置值（业务代码中使用）
     * @param string $groupKey 分组键名
     * @param string|null $configKey 配置项键名（不传则返回整个分组）
     * @param mixed $default 默认值
     * @return mixed
     */
    public function get(string $groupKey, ?string $configKey = null, mixed $default = null): mixed
    {
        $config = $this->configModel
            ->remember(3600)
            ->where('group_key', $groupKey)
            ->where('status', 1)    
            ->first();

        if (!$config) {
            return $default;
        }

        // 不指定 configKey，返回整个配置
        if ($configKey === null) {
            return $config->config_data;
        }

        // 返回指定的配置项
        return $config->config_data[$configKey] ?? $default;
    }

    /**
     * 刷新配置缓存
     * @return bool
     */
    public function refresh(): bool
    {
        $this->configModel->flushQueryCache();
        return true;
    }

}
