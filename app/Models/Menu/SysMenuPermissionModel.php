<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 菜单权限关联模型
 */
class SysMenuPermissionModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_menu_permission';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'menu_id', 'permission_id', 'create_by', 'update_by', 'update_time','create_time'
    ];

    // 查询白名单字段
    protected $whereableFields = [
        'menu_id', 'permission_id', 'create_time', 'update_time'
    ];

    // 排序白名单字段
    protected $orderableFields = [
        'id', 'create_time', 'update_time'
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 关联到菜单
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(SysMenusModel::class, 'menu_id', 'id');
    }

    /**
     * 关联到权限
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(SysPermissionDictModel::class, 'permission_id', 'id');
    }

    /**
     * 创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
