<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 岗位角色关联模型
 */
class SysPositionRoleModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_position_role';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'position_id', 'role_id', 'create_time'
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'position_id', 'role_id', 'create_time'
    ];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 关联到岗位
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(SysPositionModel::class, 'position_id', 'id');
    }
    
    /**
     * 关联到角色
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(SysRoleModel::class, 'role_id', 'id');
    }
    
    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id');
    }
}
