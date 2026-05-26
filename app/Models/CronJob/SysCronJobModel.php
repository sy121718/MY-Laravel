<?php
declare(strict_types=1);

namespace App\Models\CronJob;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 定时任务模型
 * 对应表：sys_cron_job
 *
 * @property int $id ID
 * @property string $job_name 任务名称
 * @property string|null $job_category 任务分类
 * @property string|null $description 任务描述
 * @property string $cron_expression Cron表达式
 * @property string $command 执行命令
 * @property int $status 状态 0=禁用,1=启用
 * @property int|null $sort_order 排序值
 * @property string|null $last_sync_time 上次同步时间
 * @property int|null $create_by 创建人ID
 * @property int|null $update_by 更新人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysCronJobModel extends BaseModel
{
    use HasFactory;

    protected $table = 'sys_cron_job';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'job_name',
        'job_category',
        'description',
        'cron_expression',
        'command',
        'status',
        'sort_order',
        'last_sync_time',
        'create_by',
        'update_by',
    ];

    // JSON 字段自动转换
    protected $casts = [
        'sort_order' => 'integer',
        'status' => 'integer',
        'last_sync_time' => 'datetime',
    ];

    // 查询白名单字段
    protected array $whereableFields = [
        'job_category', 'status',
    ];

    // 排序白名单字段
    protected array $orderableFields = [
        'id', 'sort_order', 'last_sync_time', 'create_time', 'update_time'
    ];

    // 模糊查询白名单字段
    protected array $searchableFields = [
        'job_name', 'description', 'command',
    ];

    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id');
    }

    /**
     * 更新者
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id');
    }
}
