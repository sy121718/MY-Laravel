<?php
declare(strict_types=1);

namespace App\Models\Dict;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 数据字典模型
 * 对应表：sys_dict
 *
 * @property int $id ID
 * @property string $dict_name 字典名称
 * @property string $dict_code 字典编码
 * @property string|null $dict_type 字典类型
 * @property int $status 状态 0=禁用,1=启用
 * @property int|null $create_by 创建人ID
 * @property int|null $update_by 更新人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysDictModel extends BaseModel
{
    use HasFactory;

    protected $table = 'sys_dict';
    protected $primaryKey = 'id';

    protected $fillable = [
        'dict_name',
        'dict_code',
        'dict_type',
        'status',
        'create_by',
        'update_by',
        'create_time',
        'update_time',
    ];

    protected array $whereableFields = ['dict_name', 'dict_code', 'dict_type', 'status'];
    protected array $orderableFields = ['id', 'create_time', 'update_time'];
    protected array $searchableFields = ['dict_name', 'dict_code'];

    /**
     * 字典项关联
     */
    public function items(): HasMany
    {
        return $this->hasMany(SysDictItemModel::class, 'dict_id', 'id')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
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
        return \Database\Factories\Dict\SysDictModelFactory::new();
    }
}
