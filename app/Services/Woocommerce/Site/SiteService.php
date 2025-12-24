<?php
declare(strict_types=1);

namespace App\Services\Woocommerce\Site;

use App\Models\Woocommerce\Site\SiteModel;
use App\Models\Woocommerce\Site\AdminSiteModel;
use App\Models\System\SysAdminModel;
use App\Services\Woocommerce\Tools\CountryTool;
use App\Services\Woocommerce\WooApiService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * WooCommerce站点配置服务层
 */
class SiteService
{
    public function __construct(
        protected SiteModel $siteModel,
        protected AdminSiteModel $adminSiteModel,
        protected SysAdminModel $adminModel,
        protected CountryTool $countryTool,
        protected WooApiService $wooApiService,
    ) {}


    /**
     * 获取用户自己的站点配置列表
     */
    public function getMyList(array $data = []):array
    {
        // 获取当前用户信息
        $adminId = currentUser('id');
        $isSuperAdmin = currentUser('is_admin');
        $whereConditions = $this->siteModel->parseWhere($data);
        $order = $this->siteModel->parseOrder($data);
        // 如果是超级管理员，返回所有站点
        if ($isSuperAdmin) {
            $query = $this->siteModel
                ->with(['creator'])
                ->where($whereConditions);
        } else {
            // 普通用户：只查询明确分配给用户的站点（通过sys_admin_site表）
            $query = $this->siteModel
                ->with(['creator'])
                ->whereExists(function($subQuery) use ($adminId) {
                    $subQuery->select(DB::raw(1))
                             ->from('sys_admin_site')
                             ->whereColumn('sys_admin_site.site_id', 'woocommerce_site.id')
                             ->where('sys_admin_site.admin_id', $adminId);
                })
                ->where($whereConditions);
        }

        // 搜索功能
        if (!empty($data['search'])) {
            $query->whereMultiLike($this->siteModel->searchableFields, $data['search']);
        }

        $sites = $query
            ->orderBy($order['field'] ?? 'id', $order['direction'] ?? 'desc')
            ->get();

        return $sites->toArray();
    }

    /**
     * 获取所有站点配置列表（超管权限）
     */
    public function getAllList(array $data = []): LengthAwarePaginator
    {
        // 获取当前用户信息并检查权限
        $isSuperAdmin = currentUser('is_admin');

        if (!$isSuperAdmin) {
            paramError('需要超级管理员权限');
        }


        $whereConditions = $this->siteModel->parseWhere($data);
        $order = $this->siteModel->parseOrder($data);

        // 构建查询 - 查询所有站点
        $query = $this->siteModel
            ->with(['creator', 'updater'])
            ->where($whereConditions);

        // 搜索功能
        if (!empty($data['search'])) {
            $query->whereMultiLike($this->siteModel->searchableFields, $data['search']);
        }

        $limit = (int)($data['limit'] ?? 15);

        $result = $query
            ->orderBy($order['field'] ?? 'id', $order['direction'] ?? 'desc')
            ->paginate($limit);


        return $result;
    }

    /**
     * 根据ID获取站点配置详情
     */
    public function getInfo($idOrData): array
    {
        $id = is_array($idOrData) ? ($idOrData['id'] ?? null) : $idOrData;

        $site = $this->siteModel
            ->with(['creator', 'updater'])
            ->find($id);
        $site ?: paramError('站点配置不存在');
        return $site->toArray();
    }

    /**
     * 创建站点配置
     */
    public function create(array $data): array
    {
        // 验证站点名称唯一性
        !$this->siteModel->isFieldUnique(['site_name' => $data['site_name']])
            && paramError("站点名称 {$data['site_name']} 已存在");
        // 验证站点URL唯一性
        !$this->siteModel->isFieldUnique(['site_url' => $data['site_url']])
            && paramError("站点URL {$data['site_url']} 已存在");

        $adminId = currentUser('id');

        DB::beginTransaction();
        try {
            // 创建站点
            $site = $this->siteModel->create($data);
            // 自动将创建者添加到站点权限表
            $this->autoAssignToCreator($adminId, $site->id);

            // 同步国家配置
            try {
                $syncResult = $this->countryTool->syncCountriesFromWooCommerce($site->id);
            } catch (\Exception $syncException) {
                paramError("国家配置同步失败: " . $syncException->getMessage());
            }

            DB::commit();
            $site->load(['creator']);
            return $site->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 更新站点配置
     */
    public function update(int $id, array $data): array
    {


        empty($data) && paramError('更新数据不能为空');
        $site = $this->siteModel->find($id);
        $site ?: paramError("站点配置ID {$id} 不存在");
        // 权限检查：只有超管或被分配此站点权限的用户可以修改
        $adminId = currentUser('id');
        $isSuperAdmin = currentUser('is_admin');
        if (!$isSuperAdmin) {
            // 检查用户是否有此站点的权限
            $hasPermission = $this->adminSiteModel
                ->where('admin_id', $adminId)
                ->where('site_id', $id)
                ->exists();

            if (!$hasPermission) {
                paramError('无权限修改此站点配置');
            }
        }

        // 验证站点名称唯一性（如果有修改）
        if (!empty($data['site_name']) && $data['site_name'] !== $site->site_name) {
            !$this->siteModel->isFieldUnique(['site_name' => $data['site_name']], $id)
                && paramError("站点名称 {$data['site_name']} 已存在");
        }

        // 验证站点URL唯一性（如果有修改）
        if (!empty($data['site_url']) && $data['site_url'] !== $site->site_url) {
            !$this->siteModel->isFieldUnique(['site_url' => $data['site_url']], $id)
                && paramError("站点URL {$data['site_url']} 已存在");
        }

        DB::beginTransaction();
        try {
            $site->update($data);
            DB::commit();

            $site->load(['creator', 'updater']);
            return $site->toArray();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 批量删除站点配置（级联删除所有关联数据）
     */
    public function batchDelete(array $data): int
    {
        $ids = $data['ids'] ?: paramError('请选择要删除的站点配置');
        DB::beginTransaction();
        try {
            $deletedCount = 0;
            foreach ($ids as $id) {
                $site = $this->siteModel->find($id);
                $site ?: paramError("站点配置ID {$id} 不存在");

                // 权限检查：只有超管或被分配此站点权限的用户可以删除
                $adminId = currentUser('id');
                $isSuperAdmin = currentUser('is_admin');
                if (!$isSuperAdmin) {
                    // 检查用户是否有此站点的权限
                    $hasPermission = $this->adminSiteModel
                        ->where('admin_id', $adminId)
                        ->where('site_id', $id)
                        ->exists();

                    if (!$hasPermission) {
                        paramError("无权限删除站点配置：{$site->site_name}");
                    }
                }

                // 级联删除所有关联数据
                $this->cascadeDeleteSiteData($id);

                // 最后删除站点配置本身
                $site->delete();
                $deletedCount++;


            }

            DB::commit();
            return $deletedCount;

        } catch (\Exception $e) {
            DB::rollBack();

            throw $e;
        }
    }

    /**
     * 级联删除站点的所有关联数据
     * @param int $siteId 站点ID
     * @return void
     */
    protected function cascadeDeleteSiteData(int $siteId): void
    {
        // 1. 删除管理员权限关联
        DB::table('sys_admin_site')->where('site_id', $siteId)->delete();

        // 2. 删除客户相关数据
        DB::table('wc_customer_billing')->where('site_id', $siteId)->delete();
        DB::table('wc_customer_shipping')->where('site_id', $siteId)->delete();
        DB::table('wc_customer_wishlist')->where('site_id', $siteId)->delete();
        DB::table('wc_customer_social_shares')->where('site_id', $siteId)->delete();
        DB::table('wc_customer_external_accounts')->where('site_id', $siteId)->delete();
        DB::table('wc_customers')->where('site_id', $siteId)->delete();

        // 3. 删除订单相关数据
        DB::table('wc_order_billing')->where('site_id', $siteId)->delete();
        DB::table('wc_order_shipping')->where('site_id', $siteId)->delete();
        DB::table('wc_order_products')->where('site_id', $siteId)->delete();
        DB::table('wc_order_coupon_lines')->where('site_id', $siteId)->delete();
        DB::table('wc_order_fee_lines')->where('site_id', $siteId)->delete();
        DB::table('wc_order_shipping_lines')->where('site_id', $siteId)->delete();
        DB::table('wc_order_tax_lines')->where('site_id', $siteId)->delete();
        DB::table('wc_order_refunds')->where('site_id', $siteId)->delete();
        DB::table('wc_orders')->where('site_id', $siteId)->delete();

        // 4. 删除商品相关数据
        DB::table('wc_products')->where('site_id', $siteId)->delete();
        DB::table('wc_categories')->where('site_id', $siteId)->delete();
        DB::table('wc_tags')->where('site_id', $siteId)->delete();
        // 5. 删除优惠券数据
        DB::table('wc_coupons')->where('site_id', $siteId)->delete();
        // 6. 删除同步日志
        DB::table('wc_sync_logs')->where('site_id', $siteId)->delete();
    }

    /**
     * 测试站点连接
     */
    public function testConnection(int $id): array
    {
        $site = $this->siteModel->find($id);
        $site ?: paramError("站点配置ID {$id} 不存在");
        $userSiteIds = $this->getUserSiteIds();
        try {
            // 调用国家同步来测试连接
            $this->countryTool->syncCountriesFromWooCommerce($id);
            return [
                'site_id' => $id,
                'site_name' => $site->site_name,
                'site_url' => $site->site_url,
            ];
        } catch (\Exception $e) {
            paramError("站点连接失败: " . $e->getMessage());
        }
    }



    /**
     * 获取用户有权限的站点下拉列表
     */
    public function selectSite(): array
    {
        $adminId = currentUser('id');
        $isSuperAdmin = currentUser('is_admin');

        // 如果是超级管理员，返回所有站点
        if ($isSuperAdmin) {
            return $this->siteModel
                ->select('id', 'site_name')
                ->where('status', 1) // 只返回启用的站点
                ->orderBy('site_name')
                ->get()
                ->toArray();
        }
        // 普通用户：只返回分配给用户的站点
        return $this->siteModel
            ->select('id', 'site_name')
            ->where('status', 1) // 只返回启用的站点
            ->whereExists(function($subQuery) use ($adminId) {
                $subQuery->select(DB::raw(1))
                         ->from('sys_admin_site')
                         ->whereColumn('sys_admin_site.site_id', 'woocommerce_site.id')
                         ->where('sys_admin_site.admin_id', $adminId);
            })
            ->orderBy('site_name')
            ->get()
            ->toArray();
    }




    public function getSitePermission(int $siteId): ?array
    {
        $adminId = currentUser('id');
        $permission = $this->adminSiteModel
            ->where('admin_id', $adminId)
            ->where('site_id', $siteId)
            ->first();
        return $permission ? $permission->toArray() : null;
    }

    /**
     * 获取当前用户有权限的站点ID列表
     */
    public function getUserSiteIds(): array
    {
        $adminId = currentUser('id');
        $isSuperAdmin = currentUser('is_admin');
        // 超级管理员返回所有启用的站点ID
        if ($isSuperAdmin) {
            return $this->siteModel
                ->where('status', 1)
                ->pluck('id')
                ->toArray();
        }
        $result = $this->adminSiteModel
            ->where('admin_id', $adminId)
            ->whereExists(function($query) {
                $query->select(DB::raw(1))
                      ->from('woocommerce_site')
                      ->whereColumn('woocommerce_site.id', 'sys_admin_site.site_id')
                      ->where('woocommerce_site.status', 1);
            })
            ->pluck('site_id')
            ->toArray();


        // 如果用户没有任何站点权限，抛出错误
        return $result ?: paramError('用户没有权限访问任何站点', 403);
    }

    /**
     * 分配网站权限给管理员（覆盖分配）
     * @param array $data ['admin_id' => int, 'site_ids' => array]
     * @return bool
     */
    public function assignSitePermissions(array $data): bool
    {
        $adminId = $data['admin_id'] ?? paramError('管理员ID不能为空');
        $siteIds = $data['site_ids'] ?? []; // 允许空数组，用于清空权限

        // 验证管理员是否存在
        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在');

        DB::beginTransaction();
        try {
            // 先删除该管理员的所有权限（覆盖分配）
            $this->adminSiteModel->where('admin_id', $adminId)->delete();
            // 如果传入空数组，则只清空权限，不分配新权限
            if (empty($siteIds)) {
                DB::commit();
                return true;
            }

            // 验证站点是否存在
            $existingSiteIds = $this->siteModel->whereIn('id', $siteIds)->pluck('id')->toArray();
            $invalidSiteIds = array_diff($siteIds, $existingSiteIds);
            !empty($invalidSiteIds) && paramError('站点ID不存在: ' . implode(', ', $invalidSiteIds));

            // 准备插入数据
            $insertData = [];
            foreach ($siteIds as $siteId) {
                $insertData[] = [
                    'admin_id' => $adminId,
                    'site_id' => $siteId
                ];
            }

            // 批量插入新权限
            $this->adminSiteModel->insert($insertData);

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 删除管理员的网站权限
     * @param array $data ['admin_id' => int, 'site_ids' => array] 或 ['admin_id' => int] 删除所有
     * @return int 删除的记录数
     */
    public function removeSitePermissions(array $data): int
    {
        $adminId = $data['admin_id'] ?? paramError('管理员ID不能为空');
        $siteIds = $data['site_ids'] ?? null;

        // 验证管理员是否存在
        $admin = $this->adminModel->find($adminId);
        !$admin && paramError('管理员不存在');

        DB::beginTransaction();
        try {
            $query = $this->adminSiteModel->where('admin_id', $adminId);
            // 如果指定了站点ID，只删除指定的
            if ($siteIds !== null) {
                if (empty($siteIds)) {
                    paramError('站点ID列表不能为空');
                }
                $query->whereIn('site_id', $siteIds);
            }
            $deletedCount = $query->delete();

            DB::commit();
            return $deletedCount;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 获取管理员的所有网站权限
     * @param int $adminId 管理员ID
     * @return array
     */
    public function getAdminSitePermissions(int $adminId): array
    {
        return $this->adminSiteModel
            ->with(['site:id,site_name,site_url,status'])
            ->where('admin_id', $adminId)
            ->get()
            ->toArray();
    }

    /**
     * 自动分配网站权限给创建者（独立方法）
     * @param int $adminId 管理员ID
     * @param int $siteId 站点ID
     * @return bool
     */
    public function autoAssignToCreator(int $adminId, int $siteId): bool
    {
        try {
            // 检查是否已存在权限记录
            $exists = $this->adminSiteModel
                ->where('admin_id', $adminId)
                ->where('site_id', $siteId)
                ->exists();

            // 如果不存在，则创建
            if (!$exists) {
                $this->adminSiteModel->create([
                    'admin_id' => $adminId,
                    'site_id' => $siteId
                ]);
            }

            return true;
        } catch (\Exception $e) {
            throw $e;
        }
    }


    public function getAllSite(): array
    {
       return $this->siteModel->where('status', 1)->select('id', 'site_name', 'site_url')->get()->toArray();
    }

    public function getSiteIds($adminId): array
    {
        // 添加调试信息

        $result = $this->adminSiteModel->where('admin_id', $adminId)->pluck('site_id')->toArray();


        return $result;
    }

}
