<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 用户岗位关联模型
 */
class SysUserPositionModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_user_position';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'user_id', 'position_id', 'is_main', 
    ];
    
    // 排序白名单字段
    protected $orderableFields = [ 'id',  'create_time'];
    
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 关联到管理员（这里的user_id指的是sys_admin.id）
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'user_id', 'id');
    }
    
    /**
     * 关联到岗位
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(SysPositionModel::class, 'position_id', 'id');
    }
    
    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id');
    }
}
