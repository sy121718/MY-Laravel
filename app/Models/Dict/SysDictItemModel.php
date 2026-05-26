<?php
declare(strict_types=1);

namespace App\Models\Dict;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 字典项模型
 * 对应表：sys_dict_item
 *
 * @property int $id ID
 * @property int $dict_id 字典ID
 * @property string $item_label 选项标签
 * @property string $item_value 选项值
 * @property int|null $sort_order 排序值
 * @property int $status 状态 0=禁用,1=启用
 * @property int|null $create_by 创建人ID
 * @property int|null $update_by 更新人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysDictItemModel extends BaseModel
{
    use HasFactory;

    protected $table = 'sys_dict_item';
    protected $primaryKey = 'id';

    protected $fillable = [
        'dict_id',
        'item_label',
        'item_value',
        'sort_order',
        'status',
        'create_by',
        'update_by',
        'create_time',
        'update_time',
    ];

    protected array $whereableFields = ['dict_id', 'item_label', 'item_value', 'status'];
    protected array $orderableFields = ['id', 'sort_order', 'create_time', 'update_time'];
    protected array $searchableFields = ['item_label', 'item_value'];

    /**
     * 所属字典
     */
    public function dict(): BelongsTo
    {
        return $this->belongsTo(SysDictModel::class, 'dict_id', 'id');
    }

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

    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Database\Factories\Dict\SysDictItemModelFactory::new();
    }
}
