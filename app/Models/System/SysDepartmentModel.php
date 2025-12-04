<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 系统部门模型
 */
class SysDepartmentModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_department';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'dept_name', 'parent_id', 'status', 'create_time', 'update_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id','create_time', 'update_time'
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'dept_name',             // 部门名称
        'dept_code',             // 部门编码
        'leader',                // 部门负责人
        'phone',                 // 联系电话
        'email',                 // 邮箱
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 部门创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
    
    /**
     * 部门更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
    
    /**
     * 部门拥有多个管理员
     */
    public function admins(): HasMany
    {
        return $this->hasMany(SysAdminModel::class, 'dept_id', 'id');
    }
    
    /**
     * 部门拥有多个子部门
     */
    public function children(): HasMany
    {
        return $this->hasMany(SysDepartmentModel::class, 'parent_id', 'id');
    }
    
    /**
     * 部门属于父部门
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(SysDepartmentModel::class, 'parent_id', 'id');
    }
    
    /**
     * 部门拥有多个岗位（只返回启用的岗位，按排序排列）
     */
    public function positions(): HasMany
    {
        return $this->hasMany(SysPositionModel::class, 'dept_id', 'id')
            ->select('id', 'position_name', 'position_code', 'dept_id', 'status', 'sort_order')
            ->where('status', 1)
            ->orderBy('sort_order', 'asc');
    }
    
    /**
     * 部门拥有多个角色（通过中间表）
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(SysRoleModel::class, 'sys_dept_role', 'dept_id', 'role_id');
    }
}
