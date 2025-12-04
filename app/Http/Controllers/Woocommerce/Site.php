<?php
declare(strict_types=1);

namespace App\Http\Controllers\Woocommerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Woocommerce\SiteRequest;
use App\Services\Woocommerce\Site\SiteService;
use App\Services\Woocommerce\Tools\CountryTool;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * WooCommerce站点配置控制器
 */
class Site extends Controller
{
    public function __construct(
        protected SiteService $siteService,
        protected CountryTool $countryTool
    ) {}

    /**
     * 获取用户自己的站点配置列表
     * GET /api/woocommerce/sites/list
     */
    public function myList(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->siteService->getMyList($data);
        return $this->success($result, '获取我的站点配置列表成功');
    }


    public function selectSite(): JsonResponse
    {
        $result = $this->siteService->selectSite();
        return $this->success($result, '获取站点下拉成功');
    }

    /**
     * 获取所有站点配置列表（超管权限）
     * GET /api/woocommerce/sites/all
     */
    public function index(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->siteService->getAllList($data);
        return $this->success($result, '获取站点配置列表成功');
    }

    /**
     * 获取站点配置详情
     * GET /api/woocommerce/sites/{id}
     */
    public function show(SiteRequest $request, int $id): JsonResponse
    {
        $result = $this->siteService->getInfo($id);
        return $this->success($result, '获取站点配置详情成功');
    }

    /**
     * 创建站点配置
     * POST /api/woocommerce/sites/create
     */
    public function store(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->siteService->create($data);
        return $this->success($result, '创建站点配置成功');
    }

    /**
     * 更新站点配置
     * POST /api/woocommerce/sites/update
     */
    public function update(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->siteService->update($data['id'], $data);
        return $this->success($result, '更新站点配置成功');
    }

    /**
     * 批量删除站点配置
     * DELETE /api/woocommerce/sites/batchDelete
     */
    public function batchDelete(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $deletedCount = $this->siteService->batchDelete($data);
        return $this->success($deletedCount, "成功删除 {$deletedCount} 个站点配置");
    }

    /**
     * 删除单个站点配置
     * DELETE /api/woocommerce/sites/delete
     */
    public function destroy(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $deletedCount = $this->siteService->batchDelete(['ids' => [$data['id']]]);
        return $this->success( $deletedCount, '删除站点配置成功');
    }

    /**
     * 测试站点连接
     * POST /api/woocommerce/sites/{id}/test
     */
    public function testConnection(SiteRequest $request, int $id): JsonResponse
    {
        $result = $this->siteService->testConnection($id);
         return $this->success($result, '连接测试成功');
    }

    /**
     * 分配网站权限给管理员
     * POST /api/woocommerce/sites/permissions/assign
     */
    public function assignPermissions(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->siteService->assignSitePermissions($data);
        return $this->success($result, '分配网站权限成功');
    }
    /**
     * 删除管理员的网站权限
     * DELETE /api/woocommerce/sites/permissions/remove
     */
    public function removePermissions(SiteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $deletedCount = $this->siteService->removeSitePermissions($data);
        return $this->success($deletedCount, "成功删除 {$deletedCount} 个网站权限");
    }
    public function getAllSite(): JsonResponse
    {
        $result = $this->siteService->getAllSite();
        return $this->success($result, '获取所有站点成功');
    }
    /**
     * 获取管理员有权限的站点ID列表
     * GET /api/woocommerce/sites/permissions/getSiteIds
     */
    public function getSiteIds(Request $request): JsonResponse
    {
        $adminId = $request->input('admin_id')??paramError('请输入用户id');
        $result = $this->siteService->getSiteIds($adminId);
        return $this->success($result, '获取站点ID列表成功');
    }

    public function country(): JsonResponse
    {

        $result = $this->countryTool->getEnabledCountries();
        return $this->success($result, '获取国家成功');
    }
}
