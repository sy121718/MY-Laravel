<?php
declare(strict_types=1);

namespace App\Models\Admin;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统管理员会话模型
 * 对应表：sys_admin_sessions
 *
 * @property int $id ID
 * @property int $admin_id 管理员ID
 * @property string $device_type 设备类型 pc/mobile/app
 * @property string|null $device_info 设备信息（JSON）
 * @property string $jwt_token JWT令牌
 * @property string $login_ip 登录IP
 * @property int $login_time 登录时间（毫秒时间戳）
 * @property int $last_active_time 最后活跃时间（毫秒时间戳）
 * @property int $expires_at 过期时间（毫秒时间戳）
 * @property int $status 状态 0=失效,1=有效
 * @property int|null $create_time 创建时间（毫秒时间戳）
 */
class SysAdminSessionsModel extends BaseModel
{
    use HasFactory;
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

    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = [
        'admin_id', 'device_type', 'login_ip', 'status', 'login_time',
        'last_active_time', 'expires_at', 'create_time'
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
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
