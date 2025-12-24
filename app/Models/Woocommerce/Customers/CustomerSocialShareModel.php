<?php

namespace App\Models\Woocommerce\Customers;

use App\Models\BaseModel;
use App\Models\Woocommerce\Customers\CustomerModel;
use Illuminate\Database\Eloquent\Model;

class CustomerSocialShareModel extends BaseModel
{
    protected $table = 'wc_customer_social_shares';

    // 关闭所有自动填充和时间戳
    public $timestamps = false;
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    protected $fillable = [
        'customer_id',
        'platform',
        'share_token',
        'share_count',
        'last_share_date',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'share_count' => 'integer',
        'last_share_date' => 'date',
    ];

    /**
     * 条件查询字段
     */
    protected $whereableFields = [
        'customer_id',           // 客户ID
        'platform',              // 平台（精确匹配）
        'share_count',           // 分享次数（范围查询）
        'last_share_date',       // 最后分享日期（范围查询）
    ];

    /**
     * 模糊搜索字段
     */
    protected $searchableFields = [
        'share_token',           // 分享令牌
    ];

    /**
     * 排序字段
     */
    protected $orderableFields = [
        'id',                    // 主键ID
        'share_count',           // 分享次数
        'last_share_date',       // 最后分享日期
    ];

    /**
     * 关联到客户表
     */
    public function customer()
    {
        return $this->belongsTo(CustomerModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }
}
