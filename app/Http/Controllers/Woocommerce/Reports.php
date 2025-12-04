<?php

namespace App\Http\Controllers\Woocommerce;
use App\Http\Controllers\Controller;
use App\Services\Woocommerce\Reports\SalesTrafficService;
use App\Services\Woocommerce\Reports\SalesProductService;
use App\Services\Woocommerce\Reports\UnitsOrdered;
use App\Services\Woocommerce\Reports\OrderedProductSales;
use App\Services\Woocommerce\Reports\SalesProductSummary;
use App\Services\Woocommerce\Reports\ReturningRateAnalysisService;
use App\Services\Woocommerce\Reports\ReturningCustomersOverallStatsService;

class Reports extends Controller
{
    public function __construct(
        protected SalesTrafficService $salesTrafficService,
        protected SalesProductService $salesProductService,
        protected UnitsOrdered $unitsOrderedService,
        protected OrderedProductSales $orderedProductSalesService,
        protected SalesProductSummary $salesProductSummaryService,
        protected ReturningRateAnalysisService $returningRateAnalysisService,
        protected ReturningCustomersOverallStatsService $returningCustomersOverallStatsService,
    ) {}



    /**
     * 销售和流量分析报表
     * 
     * 支持的参数：
     * - site_id: 站点ID（可选）
     * - start_date: 开始日期 Y-m-d（可选）
     * - end_date: 结束日期 Y-m-d（可选）
     * - group_by: 分组方式 day/week/month（默认day）
     * - zoom: 时间范围快捷选择 7D/1M/3M/6M/1Y/2Y（可选）
     * - page: 页码（可选，默认1）
     * - limit: 每页条数（可选，默认50，最大200）
     */
    public function index(\Illuminate\Http\Request $request)
    {
            $params = $request->all();
        $result = $this->salesTrafficService->analyze($params);
        return $this->success($result);
    }


    /**
     * 商品销售分析
     * - 订单 ≤ 1000: 同步返回结果
     * - 订单 > 1000: 返回task_id, 需调用taskStatus/taskResult查询
     */
    public function salesProduct(\Illuminate\Http\Request $request)
    {
        $params = $request->all();
        $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
        $result = $this->salesProductService->analyze($params);
        return $this->success($result);
    }
    
    /**
     * 查询任务状态
     * GET /api/reports/task-status/{taskId}
     */
    public function taskStatus(string $taskId)
    {
        $status = $this->salesProductService->getTaskStatus($taskId);
        return $this->success($status);
    }
    
    /**
     * 获取任务结果
     * GET /api/reports/task-result/{taskId}
     */
    public function taskResult(string $taskId)
    {
        $result = $this->salesProductService->getTaskResult($taskId);
        return $this->success($result);
    }

    /**
     * 商品销售数量分析
     * 
     * 支持的参数：
     * - site_id: 站点ID（可选）
     * - start_date: 开始日期 Y-m-d（可选）
     * - end_date: 结束日期 Y-m-d（可选）
     * - group_by: 分组方式 day/week/month（默认day）
     * - zoom: 时间范围快捷选择 7D/1M/3M/6M/1Y/2Y（可选）
     */
    public function unitsOrdered(\Illuminate\Http\Request $request)
    {
        $params = $request->all();
        $result = $this->unitsOrderedService->analyze($params);
        return $this->success($result);
    }
    public function orderedProductSales(\Illuminate\Http\Request $request)
    {
        $params = $request->all();
        $result = $this->orderedProductSalesService->analyze($params);
        return $this->success($result);
    }

	/**
	 * 商品汇总（独立业务层）
	 */
	public function salesProductSummary(\Illuminate\Http\Request $request)
	{
		$params = $request->all();
		$result = $this->salesProductSummaryService->analyze($params);
		return $this->success($result);
	}

    /**
     * 区间回头客占比分析（核心指标卡片 + 明细）
     *
     * 支持参数：
     * - site_id: 站点ID（可选）
     * - start_date: 开始日期 Y-m-d（可选，未传默认最近30天）
     * - end_date: 结束日期 Y-m-d（可选，未传默认最近30天）
     */
    public function returningRate(\Illuminate\Http\Request $request)
    {
        $params = $request->all();
        $result = $this->returningRateAnalysisService->analyze($params);
        return $this->success($result);
    }

    /**
     * 回头客整体概览统计（核心指标卡片 + 回头客明细）
     *
     * 支持参数：
     * - site_id: 站点ID（可选）
     * - start_date: 开始日期 Y-m-d（可选，不传则统计所有历史）
     * - end_date: 结束日期 Y-m-d（可选，不传则统计所有历史）
     */
    public function returningCustomersOverall(\Illuminate\Http\Request $request)
    {
        $params = $request->all();
        $result = $this->returningCustomersOverallStatsService->analyze($params);
        return $this->success($result);
    }


}
