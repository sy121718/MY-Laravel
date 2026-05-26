<?php
declare (strict_types = 1);

namespace App\Models\Notice;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 通知目标关联模型
 * 对应表：notice_target
 *
 * @property int $id ID
 * @property int $notice_id 通知ID
 * @property int $target_type 目标类型 1=全部,2=指定管理员,3=指定角色,4=指定部门
 * @property string|null $target_id 目标ID（JSON数组）
 */
class NoticeTargetModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'notice_target';
    protected $primaryKey = 'id';

    // 表中没有时间戳字段
    public $timestamps = false;

    // 表中没有 create_by/update_by 字段，禁用自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 批量赋值白名单
    protected $fillable = [
        'notice_id', 'target_type', 'target_id'
    ];

    // ==================== 关联关系定义 ====================
    
    /**
     * 关联到通知
     */
    public function notice(): BelongsTo
    {
        return $this->belongsTo(NoticeModel::class, 'notice_id', 'id');
    }
}
