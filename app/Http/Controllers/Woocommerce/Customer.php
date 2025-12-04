<?php
declare(strict_types=1);

namespace App\Http\Controllers\Woocommerce;

use App\Http\Controllers\Controller;
use App\Services\Woocommerce\Customer\CustomerService;
use App\Services\Woocommerce\Reports\CohortAnalysisService;
use App\Services\Woocommerce\Reports\CustomerValueAnalysisService;
use App\Services\Woocommerce\Reports\NewCustomersAnalysisService;
use App\Services\Woocommerce\Reports\OverviewAnalysisService;
use App\Services\Woocommerce\Reports\RepurchaseAnalysisService;
use App\Services\Woocommerce\Reports\RfmAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * WooCommerce客户控制器
 */
class Customer extends Controller
{

    public function __construct(
        protected CustomerService $customerService,
        protected OverviewAnalysisService $overviewAnalysisService,
        protected NewCustomersAnalysisService $newCustomersAnalysisService,
        protected CustomerValueAnalysisService $customerValueAnalysisService,
        protected RfmAnalysisService $rfmAnalysisService,
        protected CohortAnalysisService $cohortAnalysisService,
        protected RepurchaseAnalysisService $repurchaseAnalysisService
    ) {}


    public function getCustomers(Request $request){
        $requestParams = $request->all() ?: paramError('啥也没有');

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
       return $this->success($this->customerService->Customers($siteId, $apiParams));
    }

    public function list(Request $request){
        $param = $request->all();
        return $this->success($this->customerService->getList( $param));
    }



    public function Overview(Request $request){
        $param = $request->all();
        return $this->success($this->overviewAnalysisService->analyze($param));
    }


    public function NewCustomer(Request $request){
        $param = $request->all();
        return $this->success($this->newCustomersAnalysisService->analyze($param));
    }

    
    public function CustomerValue(Request $request){
        $param = $request->all();
        return $this->success($this->customerValueAnalysisService->analyze($param));
    }

    public function RfmCustomer(Request $request){
        $param = $request->all();
        return $this->success($this->rfmAnalysisService->analyze($param));
    }

    public function CohortCustomer(Request $request){
        $param = $request->all();
        return $this->success($this->cohortAnalysisService->analyze($param));
    }

    public function RepurchaseCustomer(Request $request){
        $param = $request->all();
        return $this->success($this->repurchaseAnalysisService->analyze($param));
    }


    /**
     * 获取客户详情分析数据
     *
     * @param int $id 客户ID
     * @param Request $request 请求参数
     *
     * 请求参数说明:
     * - start_date: 开始日期 (可选，格式: Y-m-d)
     * - end_date: 结束日期 (可选，格式: Y-m-d)
     * - group_by: 分组方式 (必需，可选值: day|week|month|year，默认: day)
     *
     * 注意: group_by 参数决定后端如何对订单数据进行分组统计
     *
     * @return JsonResponse
     */
    public function CustomerInfo(int $id , Request $request){

        $data=$request->all();
        return $this->success($this->customerService->CustomerInfo($id, $data));
    }

}
