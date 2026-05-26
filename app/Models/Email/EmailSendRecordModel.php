<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 邮件发送记录模型
 * 对应表：email_send_record
 *
 * @property int $id ID
 * @property int $email_app_id 邮件应用配置ID
 * @property int|null $template_id 邮件模板ID
 * @property int $send_status 发送状态 0=待发送,1=发送中,2=成功,3=失败
 * @property int|null $send_time 发送时间（毫秒时间戳）
 * @property int $recipient_count 收件人数
 * @property int $success_count 成功数
 * @property int $fail_count 失败数
 * @property string|null $error_msg 错误信息
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class EmailSendRecordModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'email_send_record';
    protected $primaryKey = 'id';

    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = [
        'email_app_id', 'template_id', 'send_status'
    ];

    // 模糊搜索字段白名单（用于 whereAny）
    protected array $searchableFields = [
        'subject', 'sender_email'
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
        'id', 'send_status', 'send_time', 'recipient_count',
        'success_count', 'create_time', 'update_time'
    ];


    // 自动时间戳字段
    protected $timestampFields = ['send_time', 'create_time', 'update_time'];

    // ==================== 关联关系定义 ====================

    /**
     * 关联到邮件应用配置
     */
    public function emailApp(): BelongsTo
    {
        return $this->belongsTo(EmailAppConfigModel::class, 'email_app_id', 'id');
    }

    /**
     * 关联到邮件模板
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplateModel::class, 'template_id', 'id');
    }

    /**
     * 发送记录拥有多个收件人
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(EmailSendRecipientModel::class, 'record_id', 'id');
    }

    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'create_by', 'id');
    }

    /**
     * 更新者
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'update_by', 'id');
    }
}
