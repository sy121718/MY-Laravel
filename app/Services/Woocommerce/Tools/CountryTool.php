<?php

namespace App\Services\Woocommerce\Tools;

use Illuminate\Support\Facades\DB;
use App\Services\Woocommerce\WooApiService;
use Illuminate\Support\Facades\Log;

/**
 * 国家数据工具类
 * 
 * 职责：
 * - 查询本地国家数据库
 * - 同步第三方 WooCommerce 国家配置
 * - 管理国家启用/禁用状态
 */
class CountryTool
{
    public function __construct(
        protected WooApiService $wooApiService,
    ) {}

    /**
     * 查询已启用的国家
     * 
     * @return array 国家列表 [['code' => 'IE', 'name' => 'Ireland', 'is_enabled' => 1], ...]
     */
    public function getEnabledCountries(): array
    {
        return DB::table('wc_countries')
            ->where('is_enabled', 1)
            ->select( 'code', 'name', 'is_enabled')
            ->get()
            ->toArray();
    }

    /**
     * 查询全部国家
     * 
     * @return array 国家列表
     */
    public function getAllCountries(): array
    {
        return DB::table('wc_countries')
            ->select('id', 'code', 'name', 'is_enabled')
            ->get()
            ->toArray();
    }

    /**
     * 从 WooCommerce API 同步国家配置
     * 
     * 
     * @param int $siteId 站点ID
     * @return array 同步结果 ['added' => 0, 'updated' => 0, 'disabled' => 0]
     */
    public function syncCountriesFromWooCommerce(int $siteId): array
    {
        try {
            // 1. 从 WooCommerce API 获取国家配置
            $apiResponse = $this->wooApiService->get(
                'settings/general/woocommerce_specific_allowed_countries',
                $siteId
            );
            // 提取启用的国家代码
            $enabledCountryCodes = $apiResponse['value'] ?? [];
            if (empty($enabledCountryCodes)) {
                Log::warning('WooCommerce API 返回空的国家列表', ['site_id' => $siteId]);
                return ['added' => 0, 'updated' => 0, 'disabled' => 0];
            }

            // 2. 获取 API 返回的所有国家选项
            $allCountryOptions = $apiResponse['options'] ?? [];

            $result = [
                'added' => 0,
                'updated' => 0,
                'disabled' => 0
            ];

            // 3. 处理新增和更新的国家
            foreach ($allCountryOptions as $code => $name) {
                $isEnabled = in_array($code, $enabledCountryCodes) ? 1 : 0;

                $existingCountry = DB::table('wc_countries')
                    ->where('code', $code)
                    ->first();

                if ($existingCountry) {
                    // 更新现有国家的启用状态
                    if ($existingCountry->is_enabled != $isEnabled) {
                        DB::table('wc_countries')
                            ->where('code', $code)
                            ->update(['is_enabled' => $isEnabled]);
                        $result['updated']++;
                    }
                } else {
                    // 新增国家
                    DB::table('wc_countries')->insert([
                        'code' => $code,
                        'name' => $name,
                        'is_enabled' => $isEnabled
                    ]);
                    $result['added']++;
                }
            }

            // 4. 禁用不在 API 返回列表中的国家
            $apiCountryCodes = array_keys($allCountryOptions);
            $disabledCount = DB::table('wc_countries')
                ->whereNotIn('code', $apiCountryCodes)
                ->where('is_enabled', 1)
                ->update(['is_enabled' => 0]);
            
            $result['disabled'] = $disabledCount;

            Log::info('国家数据同步完成', [
                'site_id' => $siteId,
                'result' => $result
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('国家数据同步失败', [
                'site_id' => $siteId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * 手动启用国家
     * 
     * @param string $code 国家代码
     * @return bool
     */
    public function enableCountry(string $code): bool
    {
        return DB::table('wc_countries')
            ->where('code', $code)
            ->update(['is_enabled' => 1]) > 0;
    }

    /**
     * 手动禁用国家
     * 
     * @param string $code 国家代码
     * @return bool
     */
    public function disableCountry(string $code): bool
    {
        return DB::table('wc_countries')
            ->where('code', $code)
            ->update(['is_enabled' => 0]) > 0;
}

}
