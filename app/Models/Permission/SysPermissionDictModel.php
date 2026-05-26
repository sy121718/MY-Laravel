<?php
declare (strict_types = 1);

namespace App\Models\Permission;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use App\Models\Menu\SysMenusModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 权限字典模型
 * 对应表：sys_permission_dict
 *
 * @property int $id ID
 * @property string $perm_name 权限名称
 * @property string $perm_code 权限编码
 * @property int|null $parent_id 父权限ID
 * @property string|null $api_path API路径
 * @property string|null $http_method HTTP方法 GET/POST/PUT/PATCH/DELETE/HEAD/OPTIONS
 * @property string|null $controller_method 控制器方法
 * @property int $is_public 是否公开 0=需要认证,1=公开访问
 * @property int $status 状态 0=禁用,1=启用
 * @property int|null $route_priority 路由优先级
 * @property int|null $rate_limit 速率限制（每分钟请求次数）
 * @property int|null $current_requests 当前窗口请求数
 * @property int|null $window_start_time 窗口开始时间（毫秒时间戳）
 * @property string|null $remark 备注
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysPermissionDictModel extends BaseModel
{
    use HasFactory;
    // Laravel 基本配置
    protected $table = 'sys_permission_dict';
    protected $primaryKey = 'id';

    /**
     * 允许批量赋值的字段
     * 需与 PermissionService::batchCreate 中的写入字段保持一致
     */
    protected $fillable = [
        'perm_name',
        'perm_code',
        'parent_id',
        'api_path',
        'http_method',
        'controller_method',
        'is_public',
        'status',
        'route_priority',
        'rate_limit',
        'current_requests',
        'window_start_time',
        'remark',
        'create_by',
        'update_by',
    ];

    // 查询白名单字段
    protected array $whereableFields = [
        'perm_name', 'perm_code', 'parent_id', 'api_path', 'http_method',
        'controller_method', 'is_public', 'status',
    ];

    // 模糊查询白名单字段
    protected array $searchableFields = [
        'perm_name', 'perm_code', 'api_path', 'controller_method', 'remark'
    ];

    // 排序白名单字段
    protected array $orderableFields = [
        'id', 'route_priority','create_time', 'update_time'  ];

    /**
     * 字段映射表：字段值 => 文字描述
     */
    protected array $fieldMaps = [
        'http_method' => [
            'GET' => '查询',
            'POST' => '新增',
            'PUT' => '修改',
            'PATCH' => '部分修改',
            'DELETE' => '删除',
            'HEAD' => '头信息',
            'OPTIONS' => '选项',
        ],
        'is_public' => [
            '0' => '需要认证',
            '1' => '公开访问',
        ],
        'status' => [
            '0' => '禁用',
            '1' => '启用',
        ],
    ];

    /**
     * 获取字段映射表
     */
    public function getFieldMaps(): array
    {
        return $this->fieldMaps;
    }


    // ==================== 关联关系定义 ====================

    /**
     * 权限拥有多个子权限
     */
    public function children(): HasMany
    {
        return $this->hasMany(SysPermissionDictModel::class, 'parent_id', 'id');
    }

    /**
     * 权限属于父权限
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(SysPermissionDictModel::class, 'parent_id', 'id');
    }

    /**
     * 权限拥有多个菜单（通过中间表）
     */
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(SysMenusModel::class, 'sys_menu_permission', 'permission_id', 'menu_id');
    }

    /**
     * 权限拥有多个操作日志
     */
    public function operationLogs(): HasMany
    {
        return $this->hasMany(\App\Models\Log\SysOperationLogsModel::class, 'perm_dict_id', 'id');
    }

    /**
     * 权限创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 权限更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
