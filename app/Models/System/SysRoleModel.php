<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 系统角色模型
 */
class SysRoleModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_role';
    protected $primaryKey = 'id';
    
    // 批量赋值白名单
    protected $fillable = [
        'role_name', 'role_code', 'role_type', 'data_scope', 
        'sort_order', 'status', 'remark'
    ];
    
    // 查询白名单字段
    protected $whereableFields = [
        'role_name', 'role_code', 'role_type', 'data_scope', 
        'status', 'create_time', 'update_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'role_name', 'role_type', 'sort_order', 
        'status', 'create_time', 'update_time'
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'role_name',             // 角色名称
        'role_code',             // 角色编码
        'remark',                // 备注
    ];
    
    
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
     * 角色属于多个部门（通过中间表） - 只返回ID和部门名称
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(SysDepartmentModel::class, 'sys_dept_role', 'role_id', 'dept_id')
            ->select(['sys_department.id', 'sys_department.dept_name']);
    }
    
    /**
     * 角色拥有多个岗位（通过中间表） - 只返回ID和岗位名称
     */
    public function positions(): BelongsToMany
    {
        return $this->belongsToMany(SysPositionModel::class, 'sys_position_role', 'role_id', 'position_id')
            ->select(['sys_position.id', 'sys_position.position_name']);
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
