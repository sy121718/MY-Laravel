<?php
declare (strict_types = 1);

namespace App\Models\Notice;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 通知目标关联模型
 */
class NoticeTargetModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'notice_target';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'notice_id', 'target_type', 'target_id'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'notice_id', 'target_type', 'target_id'
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 关联到通知
     */
    public function notice(): BelongsTo
    {
        return $this->belongsTo(NoticeModel::class, 'notice_id', 'id');
    }
}
