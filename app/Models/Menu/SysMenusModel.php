<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 系统菜单模型
 */
class SysMenusModel extends BaseModel
{
    // Laravel 基本配置
    /**
     * @var \Illuminate\Support\HigherOrderCollectionProxy|mixed
     */
    public mixed $type;
    protected $table = 'sys_menus';
    protected $primaryKey = 'id';

    // 批量赋值白名单（仅包含数据库实际存在的字段）
    protected $fillable = [
        'menu_code', 'menu_name', 'parent_id', 'type', 'title',
        'path', 'component', 'external_url', 'icon', 'sort_order',
        'status', 'is_hidden', 'is_public'
    ];

    // 条件查询白名单（用于等值/范围过滤，如 status=1, parent_id=0）
    protected $whereableFields = [
        'parent_id', 'type', 'status', 'is_hidden', 'is_public'
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected $orderableFields = [
        'id', 'sort_order', 'create_time', 'update_time'
    ];

    // 模糊搜索字段（用于多字段搜索框，如搜索菜单名称/编码/标题）
    protected $searchableFields = [
        'menu_code', 'menu_name', 'title'
    ];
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
