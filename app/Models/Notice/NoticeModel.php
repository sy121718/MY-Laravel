<?php
declare (strict_types = 1);

namespace App\Models\Notice;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 通知公告模型
 */
class NoticeModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'notice';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'title', 'notice_type', 'is_top', 'is_popup',
        'status', 'publish_time', 'expire_time',
        'create_time', 'update_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'title', 'notice_type', 'is_top', 
        'read_count', 'status', 'publish_time',
        'create_time', 'update_time'
    ];
    
    
    // 自动时间戳字段
    protected $timestampFields = [
        'publish_time', 'expire_time', 'create_time', 'update_time'
    ];
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 通知拥有多个目标关联
     */
    public function targets(): HasMany
    {
        return $this->hasMany(NoticeTargetModel::class, 'notice_id', 'id');
    }
    
    /**
     * 通知拥有多个阅读记录
     */
    public function readRecords(): HasMany
    {
        return $this->hasMany(NoticeReadModel::class, 'notice_id', 'id');
    }
    
    /**
     * 通知创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'create_by', 'id');
    }
    
    /**
     * 通知更新者
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'update_by', 'id');
    }
}
