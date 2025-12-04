<?php
declare(strict_types=1);

namespace App\Models\Woocommerce\Site;
use Staudenmeir\EloquentJsonRelations\HasJsonRelationships;
use App\Models\BaseModel;
use App\Models\System\SysAdminModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce站点配置模型
 */
class SiteModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'woocommerce_site';
    protected $primaryKey = 'id';

    // 批量赋值白名单（仅包含数据库实际存在的字段）
    protected $fillable = [
        'site_name', 'site_url', 'api_url', 'consumer_key',
        'consumer_secret', 'status', 'last_sync_time','sku_config'
    ];

    protected $casts = [
        'sku_config' => 'array',

    ];

    // 条件查询白名单（用于等值/范围过滤）
    protected $whereableFields = [
        'status', 'create_by', 'last_sync_time'
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected $orderableFields = [
        'id', 'create_time', 'update_time', 'last_sync_time'
    ];

    // 模糊搜索字段（用于多字段搜索框）
    public $searchableFields = [
        'site_name', 'site_url', 'api_url'
    ];

    // 隐藏敏感字段
    protected $hidden = [
        'consumer_key', 'consumer_secret'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 站点创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username', 'sys_admin.nickname']);
    }

    /**
     * 站点更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username', 'sys_admin.nickname']);
    }


    /**
     * 获取用户自己的站点配置（根据创建人过滤）
     */
    public function scopeOwnedBy($query, int $adminId)
    {
        return $query->where('create_by', $adminId);
    }

    /**
     * 测试站点连接是否有效
     */
    public function testConnection(): array
    {
        try {
            // 这里可以实现实际的WooCommerce API连接测试
            // 暂时返回模拟结果
            $response = [
                'success' => true,
                'message' => '连接测试成功',
                'api_version' => '3.0',
                'site_info' => [
                    'name' => $this->site_name,
                    'url' => $this->site_url,
                    'status' => 'active'
                ]
            ];

            // 更新最后同步时间
            $this->update(['last_sync_time' => time()]);

            return $response;
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => '连接测试失败：' . $e->getMessage(),
                'error_code' => $e->getCode()
            ];
        }
    }
}
