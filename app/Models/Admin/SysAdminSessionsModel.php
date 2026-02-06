<?php
declare(strict_types=1);

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统管理员会话模型
 * 对应表：sys_admin_sessions
 */
class SysAdminSessionsModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_admin_sessions';
    protected $primaryKey = 'id';

    // 会话表不需要自动填充创建人（登录时用户还没有Token）
    protected $autoFillCreate = false;
    protected $autoFillUpdate= false;
    // 敏感字段隐藏
    protected $hidden = ['jwt_token', 'status', 'expires_at'];
    // 允许批量赋值的字段
    protected $fillable = [
        'admin_id', 'device_type', 'device_info', 'jwt_token', 'login_ip',
        'login_time', 'last_active_time', 'expires_at', 'status'
    ];

    // 查询筛选白名单
    protected $whereableFields = [
        'admin_id', 'device_type', 'login_ip', 'status', 'login_time',
        'last_active_time', 'expires_at', 'create_time'
    ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'login_time', 'last_active_time', 'expires_at', 'create_time'
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 会话属于管理员
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'admin_id', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
