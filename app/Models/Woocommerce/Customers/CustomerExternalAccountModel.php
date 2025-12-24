<?php

namespace App\Models\Woocommerce\Customers;

use App\Models\BaseModel;
use App\Models\Woocommerce\Customers\CustomerModel;
use Illuminate\Database\Eloquent\Model;

class CustomerExternalAccountModel extends BaseModel
{
    protected $table = 'wc_customer_external_accounts';

    // 关闭所有自动填充和时间戳
    public $timestamps = false;
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    protected $fillable = [
        'customer_id',
        'platform',
        'external_id',
        'account_data',
        'sync_status',
        'last_sync_time',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'account_data' => 'array',
        'sync_status' => 'boolean',
        'last_sync_time' => 'datetime',
    ];

    /**
     * 条件查询字段
     */
    protected $whereableFields = [
        'customer_id',           // 客户ID
        'platform',              // 平台（精确匹配）
        'sync_status',           // 同步状态
        'last_sync_time',        // 最后同步时间（范围查询）
    ];

    /**
     * 模糊搜索字段
     */
    protected $searchableFields = [
        'external_id',           // 外部平台ID
        'account_data',          // 账户数据
    ];

    /**
     * 排序字段
     */
    protected $orderableFields = [
        'id',                    // 主键ID
        'last_sync_time',        // 最后同步时间
    ];

    /**
     * 关联到客户表
     */
    public function customer()
    {
        return $this->belongsTo(CustomerModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }
}
