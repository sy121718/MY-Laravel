<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 邮件配置模型
 */
class EmailConfigModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'email_config';
    protected $primaryKey = 'id';
    
    // 敏感字段隐藏
    protected $hidden = ['password'];
    
    // 查询白名单字段
    protected $whereableFields = [
        'config_name', 'host', 'username', 'from_name',
        'encryption', 'is_public', 'is_enabled',
        'create_time', 'update_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'config_name', 'host', 'is_enabled',
        'send_count_today', 'create_time', 'update_time'
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 邮件配置拥有多个应用配置
     */
    public function appConfigs(): HasMany
    {
        return $this->hasMany(EmailAppConfigModel::class, 'email_config_id', 'id');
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
