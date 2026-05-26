<?php
declare (strict_types = 1);

namespace App\Models\Notice;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 通知阅读记录模型
 * 对应表：notice_read
 *
 * @property int $id ID
 * @property int $notice_id 通知ID
 * @property int $user_id 用户ID（管理员ID）
 * @property int $read_time 阅读时间（毫秒时间戳）
 */
class NoticeReadModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'notice_read';
    protected $primaryKey = 'id';

    // 表中没有时间戳字段（read_time 是业务字段，不是 Laravel 的 created_at/updated_at）
    public $timestamps = false;

    // 表中没有 create_by/update_by 字段，禁用自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 批量赋值白名单
    protected $fillable = [
        'notice_id', 'user_id', 'read_time'
    ];

    // 自动时间戳字段
    protected $timestampFields = ['read_time'];

    // ==================== 关联关系定义 ====================

    /**
     * 关联到通知
     */
    public function notice(): BelongsTo
    {
        return $this->belongsTo(NoticeModel::class, 'notice_id', 'id');
    }

    /**
     * 关联到管理员（阅读通知的是后台管理员）
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'user_id', 'id');
    }
}
