<?php

namespace App\Models\Woocommerce\Site;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce数据同步日志模型
 * 对应表：wc_sync_logs
 */
class SyncLogModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_sync_logs';
    protected $primaryKey = 'id';

    // 使用Laravel自动时间戳（created_at, updated_at）
    protected $enableTimestamps = true;

    // 主要使用insert操作，不需要批量赋值白名单

    // 查询筛选白名单
    protected $whereableFields = [
        'id', 'site_id', 'sync_type', 'sync_action', 'wc_resource_id', 'local_resource_id', 'status'
    ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'site_id', 'sync_type', 'status', 'created_at', 'updated_at'
    ];

    // 模糊搜索字段
    public $searchableFields = [
        'sync_type', 'sync_action', 'error_message'
    ];

    // 字段类型转换
    protected $casts = [
        'site_id' => 'integer',
        'wc_resource_id' => 'integer',
        'local_resource_id' => 'integer',
        'sync_data' => 'array'
    ];

    /**
     * 同步日志所属站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id', 'id')
            ->select(['id', 'site_name', 'site_url']);
    }




}
