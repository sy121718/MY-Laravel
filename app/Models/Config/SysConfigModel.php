<?php
declare (strict_types = 1);

namespace App\Models\Config;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 系统配置模型
 * 对应表：sys_config
 *
 * @property int $id ID
 * @property string $group_key 分组键名
 * @property string $group_name 分组名称
 * @property array $config_data 配置数据（JSON）
 * @property int $status 状态 0=禁用,1=启用
 * @property string|null $remark 备注
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysConfigModel extends BaseModel
{
    use HasFactory;
    // Laravel 基本配置
    protected $table = 'sys_config';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'group_key',
        'group_name',
        'config_data',
        'status',
        'remark',
        'create_by',
        'update_by',
    ];

    // JSON 字段自动转换
    protected $casts = [
        'config_data' => 'array',
        'status' => 'integer',
    ];

    // 查询白名单字段
    protected array $whereableFields = [
        'group_key', 'group_name', 'status',
    ];

    // 排序白名单字段
    protected array $orderableFields = [ 'id', 'create_time', 'update_time' ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected array $searchableFields = [
        'group_key',             // 分组键名
        'group_name',            // 分组名称
        'remark',                // 备注
    ];

    /**
     * 字段映射表：字段值 => 文字描述
     */
    protected array $fieldMaps = [
        'status' => [
            '0' => '禁用',
            '1' => '启用',
        ],
    ];

    /**
     * 获取字段映射表
     */
    public function getFieldMaps(): array
    {
        return $this->fieldMaps;
    }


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

    /**
     * 创建模型工厂
     */
    protected static function newFactory(): Factory
    {
        return \Database\Factories\Config\SysConfigModelFactory::new();
    }
}
