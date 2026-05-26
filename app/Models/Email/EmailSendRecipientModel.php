<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 邮件收件人模型
 * 对应表：email_send_recipient
 *
 * @property int $id ID
 * @property int $record_id 发送记录ID
 * @property string $recipient_email 收件人邮箱
 * @property string|null $recipient_name 收件人姓名
 * @property int $send_status 发送状态 0=待发送,1=成功,2=失败
 * @property string|null $error_msg 错误信息
 * @property int|null $send_time 发送时间（毫秒时间戳）
 * @property int|null $create_time 创建时间（毫秒时间戳）
 */
class EmailSendRecipientModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'email_send_recipient';
    protected $primaryKey = 'id';

    // 表中没有 create_by/update_by 字段，禁用自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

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
