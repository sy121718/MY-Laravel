<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 邮件收件人模型
 */
class EmailSendRecipientModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'email_send_recipient';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'record_id', 'recipient_email', 'send_status', 'send_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'record_id', 'recipient_email', 'send_status', 'send_time'
    ];
    
    
    // 自动时间戳字段
    protected $timestampFields = ['send_time'];
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 关联到发送记录
     */
    public function sendRecord(): BelongsTo
    {
        return $this->belongsTo(EmailSendRecordModel::class, 'record_id', 'id');
    }
}
