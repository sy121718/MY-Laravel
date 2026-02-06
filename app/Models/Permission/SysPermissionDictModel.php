<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 权限字典模型
 */
class SysPermissionDictModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_permission_dict';
    protected $primaryKey = 'id';

    /**
     * 允许批量赋值的字段
     * 需与 PermissionService::batchCreate 中的写入字段保持一致
     */
    protected $fillable = [
        'perm_name',
        'perm_code',
        'parent_id',
        'api_path',
        'http_method',
        'controller_method',
        'is_public',
        'status',
        'route_priority',
        'rate_limit',
        'current_requests',
        'window_start_time',
        'remark',
        'create_by',
        'update_by',
    ];

    // 查询白名单字段
    protected $whereableFields = [
        'perm_name', 'perm_code', 'parent_id', 'api_path', 'http_method',
        'controller_method', 'is_public', 'status',
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'perm_name', 'perm_code', 'api_path', 'controller_method', 'remark'
    ];

    // 排序白名单字段
    protected $orderableFields = [
        'id', 'route_priority','create_time', 'update_time'  ];


    // ==================== 关联关系定义 ====================

    /**
     * 权限拥有多个子权限
     */
    public function children(): HasMany
    {
        return $this->hasMany(SysPermissionDictModel::class, 'parent_id', 'id');
    }

    /**
     * 权限属于父权限
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(SysPermissionDictModel::class, 'parent_id', 'id');
    }

    /**
     * 权限拥有多个菜单（通过中间表）
     */
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(SysMenusModel::class, 'sys_menu_permission', 'permission_id', 'menu_id');
    }

    /**
     * 权限拥有多个操作日志
     */
    public function operationLogs(): HasMany
    {
        return $this->hasMany(\App\Models\Log\SysOperationLogsModel::class, 'perm_dict_id', 'id');
    }

    /**
     * 权限创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 权限更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
