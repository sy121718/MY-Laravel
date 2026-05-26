<?php
declare (strict_types = 1);

namespace App\Models\Menu;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use App\Models\Permission\SysPermissionDictModel;
use App\Models\Role\SysRoleModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 系统菜单模型
 * 对应表：sys_menus
 *
 * @property int $id ID
 * @property string $menu_code 菜单编码
 * @property string $menu_name 菜单名称
 * @property int|null $parent_id 父菜单ID
 * @property int|string $type 菜单类型 0=目录,1=菜单,2=按钮,3=外链
 * @property string|null $title 菜单标题
 * @property string|null $path 路由路径
 * @property string|null $component 组件路径
 * @property string|null $external_url 外链URL
 * @property string|null $icon 图标
 * @property int|null $sort_order 排序值
 * @property int $status 状态 0=禁用,1=启用
 * @property int $is_hidden 是否隐藏 0=显示,1=隐藏
 * @property int $is_public 是否公开 0=需要登录,1=公开访问
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysMenusModel extends BaseModel
{
    use HasFactory;

    protected $table = 'sys_menus';
    protected $primaryKey = 'id';

    // 字典映射自动检测（dictFields 留空，系统自动从数据库加载）

    // 批量赋值白名单（仅包含数据库实际存在的字段）
    protected $fillable = [
        'menu_code', 'menu_name', 'parent_id', 'type', 'title',
        'path', 'component', 'external_url', 'icon', 'sort_order',
        'status', 'is_hidden', 'is_public'
    ];

    // 条件查询白名单（用于等值/范围过滤，如 status=1, parent_id=0）
    protected array $whereableFields = [
        'parent_id', 'type', 'status', 'is_hidden', 'is_public'
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected array $orderableFields = [
        'id', 'sort_order', 'create_time', 'update_time'
    ];

    // 模糊搜索字段（用于多字段搜索框，如搜索菜单名称/编码/标题）
    protected array $searchableFields = [
        'menu_code', 'menu_name', 'title'
    ];

    /**
     * 字段映射表：字段值 => 文字描述
     */
    protected array $fieldMaps = [
        'type' => [
            '0' => '目录',
            '1' => '菜单',
            '2' => '按钮',
            '3' => '外链',
            'directory' => '目录',
            'menu' => '菜单',
            'button' => '按钮',
        ],
        'status' => [
            '0' => '禁用',
            '1' => '启用',
        ],
        'is_hidden' => [
            '0' => '显示',
            '1' => '隐藏',
        ],
        'is_public' => [
            '0' => '需要登录',
            '1' => '公开访问',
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
     * 菜单拥有多个子菜单
     */
    public function children(): HasMany
    {
        return $this->hasMany(SysMenusModel::class, 'parent_id', 'id');
    }

    /**
     * 菜单拥有多个角色（通过中间表） - 只返回ID、角色名和角色码
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(SysRoleModel::class, 'sys_role_menu', 'menu_id', 'role_id')
            ->select(['sys_role.id', 'sys_role.role_name', 'sys_role.role_code']);
    }

    /**
     * 菜单拥有多个权限（通过中间表） - 只返回ID和权限名称
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(SysPermissionDictModel::class, 'sys_menu_permission', 'menu_id', 'permission_id')
            ->select(['sys_permission_dict.id', 'sys_permission_dict.perm_name']);
    }

    /**
     * 菜单创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 菜单更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
