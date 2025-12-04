<?php

namespace App\Services\Woocommerce;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Woocommerce\Site\SiteModel;
/**
 * WooCommerce API 基础服务类
 *
 * 职责：
 * - 专门负责第三方WooCommerce API请求
 * - 封装HTTP请求、处理Basic Auth认证、错误处理
 * - 返回原始JSON数据，不做任何业务处理
 */
class WooApiService
{



    public function __construct(
        protected SiteModel $siteModel,
    ) {}
    /**
     *
     *
     * @param string $endpoint 接口端点 (如: products, orders, customers, categories)
     * @param array $siteConfig 站点配置 [site_url, consumer_key, consumer_secret]
     * @param array $params 请求参数 (如: page, per_page, status等)
     * @return array 原始响应数据
     */
    public function get(string $endpoint, int $siteId, array $params = [])
    {
        try {
            $siteConfig = $this->getSiteConfig($siteId);
            Log::info('siteConfig', $siteConfig);
            // 构建完整的 API URL
            $fullUrl = $this->buildApiUrl($siteConfig['api_url'], $endpoint);
            Log::info('请求URL', ['url' => $fullUrl, 'params' => $params]);
            // 发送HTTP请求
            $response = Http::withBasicAuth(
                $siteConfig['consumer_key'],
                $siteConfig['consumer_secret']
            )
            ->timeout(30)
            ->retry(3, 1000) // 重试3次，间隔1秒
            ->withOptions([
                'verify' => false, // 开发环境跳过SSL验证
                'curl' => [
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                ]
            ])
             // 添加自定义请求头（包含Cookie和User-Agent等）
             ->withHeaders([
                'Cookie' => "webtraffic={$this->setWebTrafficCookie()}",
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/118.0.0.0 Safari/537.36',
                'Accept' => '*/*',
                'Connection' => 'keep-alive'
            ])
            ->get($fullUrl, $params);

            Log::info('response', $response->json());
            $data = $response->json();

            return $data;

        } catch (\Exception $e) {
            Log::error('WooApiService get error', ['message' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 构建规范的 API URL
     * 处理各种 URL 格式问题：
     * - 移除末尾多余的斜杠
     * - 移除重复的斜杠
     * - 确保 api_url 和 endpoint 之间只有一个斜杠
     *
     * @param string $apiUrl API 基础 URL
     * @param string $endpoint 端点路径
     * @return string 规范化的完整 URL
     */
    private function buildApiUrl(string $apiUrl, string $endpoint): string
    {
        // 1移除 api_url 末尾的所有斜杠
        $apiUrl = rtrim($apiUrl, '/');

        //  移除 endpoint 开头的所有斜杠
        $endpoint = ltrim($endpoint, '/');

        // 拼接 URL，确保中间只有一个斜杠
        $fullUrl = $apiUrl . '/' . $endpoint;

        // 处理可能存在的双斜杠（除了协议部分的 ://）
        // 先保护协议部分
        $fullUrl = preg_replace('#(?<!:)//+#', '/', $fullUrl);

        return $fullUrl;
    }

    /**
     * 生成并设置webtraffic Cookie，返回Cookie值（合并UUID生成逻辑）
     */
    private function setWebTrafficCookie(): string
    {
        // 生成UUID（整合原createUuid逻辑）
        $str = md5(uniqid(mt_rand(), true));
        $uuid = substr($str, 0, 8) . '-'
              . substr($str, 8, 4) . '-'
              . substr($str, 12, 4) . '-'
              . substr($str, 16, 4) . '-'
              . substr($str, 20, 12);

        // 设置Cookie
        $expire = time() + 60 * 60 * 24 * 7; // 7天有效期
        setcookie('webtraffic', $uuid, $expire, '/', '', 1);

        return $uuid;
    }




    /**
     * 获取站点配置信息
     *
     * @param int $siteId 站点ID
     * @return array 站点配置
     */
    private function getSiteConfig(int $siteId): array
    {
        // 从数据库获取站点配置
        return $this->siteModel
            ->where('id', $siteId)
            ->where('status', 1) // 只获取启用的站点
            ->first()
            ->makeVisible(['consumer_key', 'consumer_secret'])
            ->toArray()?:paramError("站点不存在或已禁用: ID {$siteId}");
    }
}
