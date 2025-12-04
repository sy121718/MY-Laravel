<?php
declare (strict_types = 1);

namespace App\Models\Notice;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 通知阅读记录模型
 */
class NoticeReadModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'notice_read';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'notice_id', 'user_id', 'read_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'notice_id', 'user_id', 'read_time'
    ];
    
    
    // 自动时间戳字段
    protected $timestampFields = ['read_time'];
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 关联到通知
     */
    public function notice(): BelongsTo
    {
        return $this->belongsTo(NoticeModel::class, 'notice_id', 'id');
    }
    
    /**
     * 关联到管理员（阅读通知的是后台管理员）
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'user_id', 'id');
    }
}
