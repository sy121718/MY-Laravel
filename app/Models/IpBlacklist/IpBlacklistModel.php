<?php
declare(strict_types=1);

namespace App\Models\IpBlacklist;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * IP 拉黑模型
 * 对应表：ip_blacklist
 * 用于管理 IP 地址拉黑记录，支持自动拉黑、手动拉黑、解除拉黑等操作
 *
 * @property int $id ID
 * @property string $ip_address IP地址
 * @property string $error_type 错误类型 login_failure/api_abuse/sql_injection/xss_attack/other
 * @property string|null $ban_reason 拉黑原因
 * @property int $ban_duration 拉黑时长（分钟）
 * @property int $banned_at 拉黑时间（毫秒时间戳）
 * @property int $banned_until 拉黑到期时间（毫秒时间戳）
 * @property int $ban_count 累计拉黑次数
 * @property int|null $operator_id 操作人ID
 * @property int $status 状态 0=已失效,1=生效中,2=手动解除
 * @property string|null $remark 备注
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class IpBlacklistModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'ip_blacklist';
    protected $primaryKey = 'id';

    // 表中没有 create_by/update_by 字段，使用 operator_id 代替，禁用自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 批量赋值白名单
    protected $fillable = [
        'ip_address',
        'error_type',
        'ban_reason',
        'ban_duration',
        'banned_at',
        'banned_until',
        'ban_count',
        'operator_id',
        'status',
        'remark',
    ];

    // 查询白名单字段
    protected array $whereableFields = [
        'ip_address',
        'error_type',
        'status',
        'banned_until',
        'operator_id',
    ];

    // 排序白名单字段
    protected array $orderableFields = [
        'id',
        'ip_address',
        'error_type',
        'ban_count',
        'banned_at',
        'banned_until',
        'create_time',
        'update_time',
    ];

    // 模糊查询白名单字段
    protected array $searchableFields = [
        'ip_address',
        'ban_reason',
        'remark',
    ];

    /**
     * 错误类型常量
     */
    public const ERROR_TYPE_LOGIN_FAILURE = 'login_failure';      // 登录失败
    public const ERROR_TYPE_API_ABUSE = 'api_abuse';              // API 滥用
    public const ERROR_TYPE_SQL_INJECTION = 'sql_injection';      // SQL 注入
    public const ERROR_TYPE_XSS_ATTACK = 'xss_attack';            // XSS 攻击
    public const ERROR_TYPE_OTHER = 'other';                      // 其他

    /**
     * 状态常量
     */
    public const STATUS_EXPIRED = 0;     // 已失效
    public const STATUS_ACTIVE = 1;      // 生效中
    public const STATUS_MANUAL_LIFTED = 2; // 手动解除

    /**
     * 默认拉黑时长（分钟）
     */
    public const DEFAULT_BAN_DURATION = 30;

    /**
     * 字段映射表：字段值 => 文字描述
     */
    protected array $fieldMaps = [
        'error_type' => [
            'login_failure' => '登录失败',
            'api_abuse' => 'API 滥用',
            'sql_injection' => 'SQL 注入',
            'xss_attack' => 'XSS 攻击',
            'other' => '其他',
        ],
        'status' => [
            '0' => '已失效',
            '1' => '生效中',
            '2' => '手动解除',
        ],
    ];

    /**
     * 获取字段映射表
     */
    public function getFieldMaps(): array
    {
        return $this->fieldMaps;
    }

    // ==================== 作用域查询 ====================

    /**
     * 只查询生效中的拉黑记录
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('banned_until', '>', now());
    }

    /**
     * 查询指定 IP 的最新生效拉黑记录
     */
    public function scopeActiveForIp($query, string $ip)
    {
        return $query->where('ip_address', $ip)
            ->where('status', self::STATUS_ACTIVE)
            ->where('banned_until', '>', now())
            ->orderByDesc('banned_until');
    }

    // ==================== 关联关系定义 ====================

    /**
     * 操作人（管理员）
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'operator_id', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    // ==================== 辅助方法 ====================

    /**
     * 检查 IP 是否被拉黑
     *
     * @param string $ip IP 地址
     * @return bool true=已拉黑，false=未拉黑
     */
    public function isIpBanned(string $ip): bool
    {
        return $this->activeForIp($ip)->exists();
    }

    /**
     * 获取 IP 的拉黑记录
     *
     * @param string $ip IP 地址
     * @return IpBlacklistModel|null
     */
    public function getActiveBanForIp(string $ip): ?IpBlacklistModel
    {
        return $this->activeForIp($ip)->first();
    }

    /**
     * 计算 IP 的累计拉黑次数
     *
     * @param string $ip IP 地址
     * @return int 累计拉黑次数
     */
    public function getBanCountForIp(string $ip): int
    {
        return (int) $this->where('ip_address', $ip)->max('ban_count') ?: 0;
    }
}
