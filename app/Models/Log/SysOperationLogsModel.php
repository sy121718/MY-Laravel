<?php
declare (strict_types = 1);

namespace App\Models\Log;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统操作日志模型
 */
class SysOperationLogsModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_operation_logs';
    protected $primaryKey = 'id';
    
    // 查询白名单字段
    protected $whereableFields = [
        'admin_id', 'menu_id', 'perm_dict_id', 'operation', 
        'api_path', 'http_method', 'ip', 'result', 
    ];
    
    // 排序白名单字段
    protected $orderableFields = [
        'id', 'admin_id', 'operation', 'result', 
        'execution_time', 'create_time'
    ];
    
    
    // 自动时间戳字段
    protected $timestampFields = ['create_time'];
    
    // ==================== 关联关系定义 ====================
    
    /**
     * 操作日志属于管理员
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'admin_id', 'id');
    }
    
    /**
     * 操作日志关联菜单
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysMenusModel::class, 'menu_id', 'id');
    }
    
    /**
     * 操作日志关联权限字典
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysPermissionDictModel::class, 'perm_dict_id', 'id');
    }
    
    /**
     * 日志创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\System\SysAdminModel::class, 'create_by', 'id');
    }
}
