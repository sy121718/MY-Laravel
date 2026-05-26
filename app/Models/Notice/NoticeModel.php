<?php
declare (strict_types = 1);

namespace App\Models\Notice;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 通知公告模型
 * 对应表：notice
 *
 * @property int $id ID
 * @property string $title 通知标题
 * @property string|null $content 通知内容
 * @property int $notice_type 通知类型 1=系统通知,2=公告,3=提醒,4=警告
 * @property int $is_top 是否置顶 0=普通,1=置顶
 * @property int $is_popup 是否弹窗 0=不弹窗,1=弹窗
 * @property int $status 状态 0=草稿,1=已发布,2=已撤回
 * @property int|null $publish_time 发布时间（毫秒时间戳）
 * @property int|null $expire_time 过期时间（毫秒时间戳）
 * @property int $read_count 阅读次数
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 * @property int|null $deleted_at 删除时间（毫秒时间戳）
 */
class NoticeModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'notice';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'title', 'content', 'notice_type', 'is_top', 'is_popup',
        'status', 'publish_time', 'expire_time', 'read_count',
        'create_by', 'update_by', 'create_time', 'update_time', 'deleted_at'
    ];

    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = [
        'notice_type', 'is_top', 'is_popup', 'status', 'publish_time', 'expire_time', 'read_count'
    ];

    // 模糊搜索字段白名单（用于 whereAny）
    protected array $searchableFields = [
        'title', 'content'
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
        'id', 'title', 'notice_type', 'is_top',
        'read_count', 'status', 'publish_time', 'expire_time'
    ];


    // 自动时间戳字段
    protected $timestampFields = [
        'publish_time', 'expire_time', 'create_time', 'update_time'
    ];

    /**
     * 字段映射表：字段值 => 文字描述
     */
    protected array $fieldMaps = [
        'notice_type' => [
            '1' => '系统通知',
            '2' => '公告',
            '3' => '提醒',
            '4' => '警告',
        ],
        'is_top' => [
            '0' => '普通',
            '1' => '置顶',
        ],
        'is_popup' => [
            '0' => '不弹窗',
            '1' => '弹窗',
        ],
        'status' => [
            '0' => '草稿',
            '1' => '已发布',
            '2' => '已撤回',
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
     * 通知拥有多个目标关联
     */
    public function targets(): HasMany
    {
        return $this->hasMany(NoticeTargetModel::class, 'notice_id', 'id');
    }

    /**
     * 通知拥有多个阅读记录
     */
    public function readRecords(): HasMany
    {
        return $this->hasMany(NoticeReadModel::class, 'notice_id', 'id');
    }

    /**
     * 通知创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'create_by', 'id');
    }

    /**
     * 通知更新者
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'update_by', 'id');
    }
}
