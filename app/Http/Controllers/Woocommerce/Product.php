<?php
declare(strict_types=1);

namespace App\Http\Controllers\Woocommerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Woocommerce\SiteRequest;
use App\Services\Woocommerce\Site\SiteService;
use App\Services\Woocommerce\Product\ProductService;
use App\Services\Woocommerce\Product\CategoriesService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * WooCommerce商品控制器
 */
class Product extends Controller
{

    public function __construct(
        protected ProductService $productService,
        protected CategoriesService $categoriesService
    ) {}


    public function getProducts(Request $request){
        $requestParams = $request->all() ?: paramError('啥也没有');

        // 构建WooCommerce API参数
        $apiParams = [
            // ===== 基础分页参数 =====
            'per_page' => $requestParams['per_page'] ?? 100,        // 每页条数 (1-100)
            'page' => $requestParams['page'] ?? 1,                  // 页码
            'offset' => $requestParams['offset'] ?? null,           // 偏移量
            // ===== 搜索参数 =====
            'search' => $requestParams['search'] ?? null,           // 搜索关键词
            // ===== 时间范围筛选 =====
            'after' => $requestParams['after'] ?? null,             // 在指定时间之后 (ISO8601格式: 2023-01-01T00:00:00)
            'before' => $requestParams['before'] ?? null,           // 在指定时间之前 (ISO8601格式: 2023-12-31T23:59:59)
            // ===== ID筛选 =====
            'include' => $requestParams['include'] ?? null,         // 包含特定订单ID (逗号分隔: 123,456,789)
            // ===== 状态筛选 =====
            'status' => $requestParams['status'] ?? null,           // 订单状态 (pending,processing,on-hold,completed,cancelled,refunded,failed)
        ];

        $apiParams = array_filter($apiParams, function($value) {
            return $value !== null && $value !== '';
        });

        $siteId = (int)($requestParams['site_id']);
       return $this->success($this->productService->Products($siteId, $apiParams));






    }





    public function list(Request $request){
        $param = $request->all();
        return $this->success($this->productService->getList( $param));
    }

    public function categoriesAll(Request $request){
        $param = $request->all();
        return $this->success($this->categoriesService->getAll( $param));
    }
    





}
