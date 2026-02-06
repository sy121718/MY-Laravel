<?php

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;

/**
 * 系统管理员角色关联模型
 * 对应表：sys_admin_role
 */
class SysAdminRoleModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_admin_role';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'admin_id', 'role_id'
    ];

    // 查询筛选白名单
    protected $whereableFields = [
        'admin_id', 'role_id', 'create_time', 'create_by'
    ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'admin_id', 'role_id', 'create_time'
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 关联到管理员
     */
    public function admin()
    {
        return $this->belongsTo(SysAdminModel::class, 'admin_id', 'id');
    }

    /**
     * 关联到角色
     */
    public function role()
    {
        return $this->belongsTo(SysRoleModel::class, 'role_id', 'id');
    }

    /**
     * 创建者
     */
    public function creator()
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id');
    }
}
