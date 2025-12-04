<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 岗位模型
 */
class SysPositionModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_position';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'position_name', 'position_code', 'dept_id',
        'status', 'create_time', 'update_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'position_name', 'dept_id', 'sort_order', 
        'status', 'create_time', 'update_time'
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'position_name',         // 岗位名称
        'position_code',         // 岗位编码
        'remark',                // 备注
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 岗位属于一个部门 - 只返回ID和部门名称
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(SysDepartmentModel::class, 'dept_id', 'id')
            ->select(['sys_department.id', 'sys_department.dept_name']);
    }
    
    /**
     * 岗位拥有多个用户（通过中间表）
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(SysAdminModel::class, 'sys_user_position', 'position_id', 'user_id');
    }
    
    /**
     * 岗位拥有多个角色（通过中间表）
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(SysRoleModel::class, 'sys_position_role', 'position_id', 'role_id');
    }
    
    /**
     * 岗位创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
    
    /**
     * 岗位更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
