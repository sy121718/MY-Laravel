<?php
declare (strict_types = 1);

namespace App\Models\Role;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use App\Models\Menu\SysMenusModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 系统角色模型
 * 对应表：sys_role
 *
 * @property int $id ID
 * @property string $role_name 角色名称
 * @property string $role_code 角色编码
 * @property int $role_type 角色类型 1=岗位角色,2=功能角色,3=管理角色
 * @property int|null $data_scope 数据权限范围 1=全部,2=本部门,3=本部门及以下,4=仅本人,5=自定义
 * @property int|null $sort_order 排序值
 * @property int $status 状态 0=禁用,1=启用
 * @property string|null $remark 备注
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysRoleModel extends BaseModel
{
    use HasFactory;
    // Laravel 基本配置
    protected $table = 'sys_role';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'role_name', 'role_code', 'role_type', 'data_scope',
        'sort_order', 'status', 'remark', 'create_by', 'update_by'
    ];

    // 查询白名单字段
    protected array $whereableFields = [
        'role_name', 'role_code', 'role_type', 'data_scope',
        'status', 'create_time', 'update_time'
    ];

    // 排序白名单字段
    protected array $orderableFields = [
        'id', 'role_name', 'role_type', 'sort_order',
        'status', 'create_time', 'update_time'
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected array $searchableFields = [
        'role_name',             // 角色名称
        'role_code',             // 角色编码
        'remark',                // 备注
    ];

    /**
     * 字段映射表：字段值 => 文字描述
     */
    protected array $fieldMaps = [
        'role_type' => [
            '1' => '岗位角色',
            '2' => '功能角色',
            '3' => '管理角色',
        ],
        'data_scope' => [
            '1' => '全部数据权限',
            '2' => '本部门数据权限',
            '3' => '本部门及以下数据权限',
            '4' => '仅本人数据权限',
            '5' => '自定义数据权限',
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
     * 角色拥有多个管理员（通过中间表）
     */
    public function admins(): BelongsToMany
    {
        return $this->belongsToMany(SysAdminModel::class, 'sys_admin_role', 'role_id', 'admin_id');
    }

    /**
     * 角色拥有多个菜单权限（通过中间表） - 只返回ID和菜单名称
     */
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(SysMenusModel::class, 'sys_role_menu', 'role_id', 'menu_id')
            ->select(['sys_menus.id', 'sys_menus.menu_name']);
    }

    /**
     * 角色创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 角色更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
