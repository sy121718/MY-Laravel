<?php

namespace App\Models\Admin;

use App\Models\BaseModel;
use App\Models\Role\SysRoleModel;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * 系统管理员模型
 * 对应表：sys_admin
 *
 * @property int $id ID
 * @property string $username 用户名
 * @property string $password 密码（加密后）
 * @property string $salt 密码盐值
 * @property string|null $name 真实姓名
 * @property string|null $nickname 昵称
 * @property string|null $avatar 头像URL
 * @property string|null $email 邮箱
 * @property string|null $phone 手机号
 * @property int $status 状态 0=禁用,1=正常,2=封禁,3=已删除
 * @property int $is_admin 是否超级管理员 0=否,1=是
 * @property int $login_failure_count 登录失败次数
 * @property int|null $locked_until 锁定到期时间（毫秒时间戳）
 * @property int|null $last_failure_time 最后失败时间（毫秒时间戳）
 * @property string|null $register_ip 注册IP地址
 * @property string|null $register_location 注册地点
 * @property string|null $last_login_ip 最后登录IP
 * @property string|null $last_login_location 最后登录地点
 * @property string|null $last_login_isp 最后登录ISP运营商
 * @property int|null $last_login_time 最后登录时间（毫秒时间戳）
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 * @property int|null $deleted_at 删除时间（毫秒时间戳）
 * @property bool $is_online 是否在线（虚拟属性）
 * @property array $online_devices 在线设备列表（虚拟属性）
 */
class SysAdminModel extends BaseModel implements JWTSubject, AuthenticatableContract
{
    use HasFactory, AuthenticatableTrait;

    // Laravel 基本配置
    protected $table = 'sys_admin';
    protected $primaryKey = 'id';

    // 敏感字段隐藏
    protected $hidden = ['password', 'salt'];

    // 批量赋值白名单
    protected $fillable = [
        'username', 'password', 'name', 'avatar', 'email', 'phone',
        'status', 'is_admin', 'login_failure_count', 'locked_until', 'last_failure_time',
        'register_ip', 'register_location', 'last_login_ip', 'last_login_location',
        'last_login_isp', 'last_login_time', 'create_by', 'create_time', 'update_by', 'update_time', 'deleted_at'
    ];

    // 添加到序列化结果的虚拟属性
    protected $appends = ['is_online', 'online_devices'];

    // ==================== 自动查询作用域白名单配置 ====================

    /**
     * 精确过滤字段白名单（用于 filter 作用域）
     */
    protected array $filterableFields = [
        'username', 'name', 'email', 'phone', 'status', 'is_admin',
        'register_location', 'last_login_location', 'last_login_isp',
    ];

    /**
     * 模糊搜索字段白名单（用于 search 作用域）
     */
    protected array $searchableFields = [
        'username', 'name', 'email', 'phone',
    ];

    /**
     * 排序字段白名单（用于 sort 作用域）
     */
    protected array $orderableFields = [
        'id', 'username', 'name', 'email', 'status', 'is_admin',
        'last_login_time', 'login_failure_count', 'create_time', 'update_time',
    ];

    // 字典映射自动检测（dictFields 留空，系统自动从数据库加载）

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
