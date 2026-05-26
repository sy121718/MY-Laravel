<?php
declare (strict_types = 1);

namespace App\Models\Log;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统操作日志模型
 * 对应表：sys_operation_logs
 *
 * @property int $id ID
 * @property int $admin_id 管理员ID
 * @property int|null $menu_id 菜单ID
 * @property int|null $perm_dict_id 权限ID
 * @property string|null $service_method 服务方法
 * @property string $operation 操作名称
 * @property string $api_path API路径
 * @property string $http_method HTTP方法
 * @property string|null $request_data 请求数据（JSON）
 * @property string|null $response_data 响应数据（JSON）
 * @property string $ip IP地址
 * @property string|null $location 地理位置
 * @property string|null $user_agent 用户代理
 * @property int $result 结果 0=失败,1=成功
 * @property string|null $content 日志内容
 * @property int|null $execution_time 执行时间（毫秒）
 * @property int|null $create_by 创建人ID
 * @property int $create_time 创建时间（毫秒时间戳）
 */
class SysOperationLogsModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'sys_operation_logs';
    protected $primaryKey = 'id';

    // 操作日志表没有 update_time 字段，禁用自动更新
    public $timestamps = true;
    const UPDATED_AT = null;

    // 批量赋值白名单
    protected $fillable = [
        'admin_id',
        'menu_id',
        'perm_dict_id',
        'service_method',
        'operation',
        'api_path',
        'http_method',
        'request_data',
        'response_data',
        'ip',
        'location',
        'user_agent',
        'result',
        'content',
        'execution_time',
        'create_by',
        'create_time',
    ];

    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = [
        'admin_id', 'menu_id', 'perm_dict_id', 'operation',
        'api_path', 'http_method', 'ip', 'result'
    ];

    // 模糊搜索字段白名单（用于 whereAny）
    protected array $searchableFields = [
        'operation', 'api_path', 'content'
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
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
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'admin_id', 'id');
    }

    /**
     * 操作日志关联菜单
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Menu\SysMenusModel::class, 'menu_id', 'id');
    }

    /**
     * 操作日志关联权限字典
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Permission\SysPermissionDictModel::class, 'perm_dict_id', 'id');
    }

    /**
     * 日志创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'create_by', 'id');
    }
}
