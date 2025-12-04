<?php

namespace App\Models\Log;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统登录日志模型
 * 对应表：sys_login_log
 */
class SysLoginLogModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_login_log';
    protected $primaryKey = 'id';
    
    // 禁用Laravel自动时间戳
    public $timestamps = false;
    // 禁用BaseModel的自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    
    // 批量赋值白名单
    protected $fillable = [
        'user_id', 'username', 'ip_address', 'location', 'user_agent',
        'device_type', 'login_time', 'status', 'msg', 'session_id'
    ];
    
    // 查询筛选白名单
    protected $whereableFields = [
        'user_id', 'username', 'ip_address', 'location', 'device_type',
       'status', 'session_id'
    ];
    
    // 排序白名单
    protected $orderableFields = [
        'id', 'login_time', 
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 登录日志属于管理员
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'user_id', 'id');
    }
}