<?php

namespace App\Models\System;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * 系统管理员模型
 * 对应表：sys_admin
 */
class SysAdminModel extends BaseModel implements JWTSubject, AuthenticatableContract
{
    use AuthenticatableTrait;

    // Laravel 基本配置
    protected $table = 'sys_admin';
    protected $primaryKey = 'id';

    // 敏感字段隐藏
    protected $hidden = ['password', 'salt'];

    // 批量赋值白名单
    protected $fillable = [
        'username', 'password', 'nickname', 'avatar', 'email', 'phone',
        'status', 'is_admin', 'login_failure_count', 'register_ip',
        'register_location', 'last_login_ip', 'last_login_location',
        'last_login_isp', 'last_login_time', 'dept_id',
        'create_by', 'update_by' 
    ];

    // 查询筛选白名单
    protected $whereableFields = [ 'username', 'nickname', 'email', 'phone', 'status', 'is_admin', 'dept_id', ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'last_login_time', 'create_time', 'update_time'
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'username',              // 用户名
        'nickname',              // 昵称
        'email',                 // 邮箱
        'phone',                 // 手机号
        'register_ip',           // 注册IP
        'last_login_ip',         // 最后登录IP
        'register_location',     // 注册地点
        'last_login_location',   // 最后登录地点
    ];

    // 添加到序列化结果的虚拟属性
    protected $appends = ['is_online', 'online_devices'];

    // Laravel 自动时间戳 - 基类已配置

    // Session配置
    protected $sessionUserKey = 'AdminData';

    // ==================== 关联关系定义 ====================

    /**
     * 管理员拥有多个角色（通过中间表） - 只返回ID、角色名和角色码
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(SysRoleModel::class, 'sys_admin_role', 'admin_id', 'role_id')
            ->select(['sys_role.id', 'sys_role.role_name', 'sys_role.role_code']);
    }

    /**
     * 管理员属于一个部门 - 只返回ID和部门名称
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(SysDepartmentModel::class, 'dept_id', 'id')
            ->select(['sys_department.id', 'sys_department.dept_name']);
    }

    /**
     * 管理员拥有多个会话
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(SysAdminSessionsModel::class, 'admin_id', 'id')
            ->select(['id', 'admin_id', 'device_type', 'device_info', 'login_ip', 'login_time', 'last_active_time', 'expires_at', 'status']);
    }

    /**
     * 管理员的活跃会话（未过期且状态为1）
     */
    public function activeSessions(): HasMany
    {
        return $this->hasMany(SysAdminSessionsModel::class, 'admin_id', 'id')
            ->select(['id', 'admin_id', 'device_type', 'device_info', 'login_ip', 'login_time', 'last_active_time', 'expires_at', 'status'])
            ->where('status', 1)
            ->where('expires_at', '>', time() * 1000); // 使用毫秒时间戳
    }

    /**
     * 判断管理员是否在线
     */
    public function getIsOnlineAttribute(): bool
    {
        // 如果已经预加载了 activeSessions，直接使用
        if ($this->relationLoaded('activeSessions')) {
            return $this->activeSessions->isNotEmpty();
        }

        // 否则执行查询
        return $this->activeSessions()->exists();
    }

    /**
     * 获取在线设备列表
     */
    public function getOnlineDevicesAttribute(): array
    {
        if ($this->relationLoaded('activeSessions')) {
            return $this->activeSessions->pluck('device_type')->unique()->values()->toArray();
        }

        return $this->activeSessions()->pluck('device_type')->unique()->toArray();
    }

    /**
     * 管理员创建的记录（通过create_by关联）
     */
    public function createdRecords(): HasMany
    {
        return $this->hasMany(SysAdminModel::class, 'create_by', 'id');
    }

    /**
     * 管理员拥有多个岗位（通过中间表）
     */
    public function positions(): BelongsToMany
    {
        return $this->belongsToMany(SysPositionModel::class, 'sys_user_position', 'user_id', 'position_id')
            ->select(['sys_position.id', 'sys_position.position_name', 'sys_position.position_code']);
    }

    /**
     * 管理员拥有多个第三方登录关联（一对多）
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SysAdminSocialModel::class, 'admin_id', 'id')
            ->select(['id', 'admin_id', 'provider_code', 'open_id', 'union_id', 'bind_time', 'last_login_time', 'status']);
    }




    // ==================== JWT 相关方法 ====================

    /**
     * 获取JWT标识符
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * 获取自定义JWT声明
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [
            'user_id' => $this->id,
            'username' => $this->username,
            'is_admin' => $this->is_admin,
            'dept_id' => $this->dept_id ?? null,
            'status' => $this->status,
            'login_time' => now()->timestamp,
        ];
    }

    /**
     * 获取用于认证的标识符字段名（主键）
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return 'id';
    }

    /**
     * 获取用于认证的密码字段
     * @return string
     */
    public function getAuthPassword()
    {
        return $this->password;
    }
}
