<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 邮件应用配置模型
 */
class EmailAppConfigModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'email_app_config';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'email_config_id', 'app_type', 'is_enabled', 'create_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'app_type', 'priority', 'is_enabled', 'create_time'
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 关联到邮件配置
     */
    public function emailConfig(): BelongsTo
    {
        return $this->belongsTo(EmailConfigModel::class, 'email_config_id', 'id');
    }
    
    /**
     * 应用配置拥有多个发送记录
     */
    public function sendRecords(): HasMany
    {
        return $this->hasMany(EmailSendRecordModel::class, 'email_app_id', 'id');
    }
    
    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'create_by', 'id');
    }
}
