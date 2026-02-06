<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 角色菜单关联模型
 */
class SysRoleMenuModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_role_menu';
    protected $primaryKey = 'id';

    // 完全禁用Laravel的时间戳自动处理
    public $timestamps = false;

    // 批量赋值白名单
    protected $fillable = [
        'role_id', 'menu_id', 'create_by', 'create_time', 'update_time'
    ];



    // 查询白名单字段
    protected $whereableFields = [
        'role_id', 'menu_id', 'create_time', 'update_time'
    ];

    // 排序白名单字段
    protected $orderableFields = [
        'id', 'role_id', 'menu_id', 'create_time', 'update_time'
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 关联到角色
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(SysRoleModel::class, 'role_id', 'id');
    }

    /**
     * 关联到菜单
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(SysMenusModel::class, 'menu_id', 'id');
    }

    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id');
    }
}
