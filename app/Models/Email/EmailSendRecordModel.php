<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 邮件发送记录模型
 */
class EmailSendRecordModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'email_send_record';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [ 'email_app_id', 'template_id', 'send_status', ];
    
    // 排序白名单字段
    protected $orderableFields = [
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
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'create_by', 'id');
    }
    
    /**
     * 更新者
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'update_by', 'id');
    }
}
