<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 邮件模板模型
 */
class EmailTemplateModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'email_template';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = ['status',];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'template_name', 'status', 'create_time', 'update_time'
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 模板拥有多个发送记录
     */
    public function sendRecords(): HasMany
    {
        return $this->hasMany(EmailSendRecordModel::class, 'template_id', 'id');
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
