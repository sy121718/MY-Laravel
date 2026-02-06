<?php
declare (strict_types = 1);

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统配置模型
 */
class SysConfigModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_config';
    protected $primaryKey = 'id';

    // JSON 字段自动转换
    protected $casts = [
        'config_data' => 'array',
        'status' => 'integer',
    ];

    // 查询白名单字段
    protected $whereableFields = [
        'group_key', 'group_name', 'status',
    ];

    // 排序白名单字段
    protected $orderableFields = [ 'id', 'create_time', 'update_time' ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'group_key',             // 分组键名
        'group_name',            // 分组名称
        'remark',                // 备注
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 配置创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 配置更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
