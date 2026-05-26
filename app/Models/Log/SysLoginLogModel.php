<?php

namespace App\Models\Log;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统登录日志模型
 * 对应表：sys_login_log
 *
 * @property int $id ID
 * @property int $user_id 用户ID
 * @property string $username 用户名
 * @property string $ip_address IP地址
 * @property string|null $location 地理位置
 * @property string|null $user_agent 用户代理
 * @property string|null $device_type 设备类型
 * @property int $login_time 登录时间（毫秒时间戳）
 * @property int $status 状态 0=失败,1=成功
 * @property string|null $msg 消息/错误信息
 * @property string|null $session_id 会话ID
 */
class SysLoginLogModel extends BaseModel
{
    use HasFactory;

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

    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = [
        'user_id', 'username', 'ip_address', 'location', 'device_type',
        'status', 'session_id'
    ];

    // 模糊搜索字段白名单（用于 whereAny）
    protected array $searchableFields = [
        'username', 'ip_address', 'location'
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
        'id', 'login_time'
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 登录日志属于管理员
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'user_id', 'id');
    }
}
