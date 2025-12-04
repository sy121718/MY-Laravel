<?php

namespace App\Models\Woocommerce\Site;

use App\Models\BaseModel;
use App\Models\System\SysAdminModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce管理员站点关联模型
 * 对应表：sys_admin_site
 */
class AdminSiteModel extends BaseModel
{

    // Laravel 基本配置
    protected $table = 'sys_admin_site';
    protected $primaryKey = 'id';

    // 禁用Laravel自动时间戳
    public $timestamps = false;
    protected $enableTimestamps = false;

    // 批量赋值白名单
    protected $fillable = [
        'admin_id', 'site_id'
    ];

    // 查询筛选白名单
    protected $whereableFields = [
        'id', 'admin_id', 'site_id'
    ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'admin_id', 'site_id'
    ];

    // 字段类型转换
    protected $casts = [
        'admin_id' => 'integer',
        'site_id' => 'integer'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 关联到管理员
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'admin_id', 'id')
            ->select(['id', 'username', 'nickname', 'email']);
    }

    /**
     * 关联到站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id', 'id')
            ->select(['id', 'site_name', 'site_url', 'status']);
    }

}
