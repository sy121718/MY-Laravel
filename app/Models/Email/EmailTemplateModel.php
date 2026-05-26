<?php
declare (strict_types = 1);

namespace App\Models\Email;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 邮件模板模型
 * 对应表：email_template
 *
 * @property int $id ID
 * @property string $template_name 模板名称
 * @property string $template_code 模板编码
 * @property string|null $subject 邮件主题
 * @property string|null $content 邮件内容（HTML）
 * @property string|null $variables 模板变量（JSON）
 * @property int $status 状态 0=禁用,1=启用
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class EmailTemplateModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'email_template';
    protected $primaryKey = 'id';

    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = ['status'];

    // 模糊搜索字段白名单（用于 whereAny）
    protected array $searchableFields = [
        'template_name', 'template_code', 'subject'
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
        'id', 'template_name', 'template_code', 'status', 'create_time', 'update_time'
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 模板拥有多个发送记录
     */
    public function sendRecords(): HasMany
    {
        return $this->hasMany(EmailSendRecordModel::class, 'template_id', 'id');
    }

    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'create_by', 'id');
    }

    /**
     * 更新者
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin\SysAdminModel::class, 'update_by', 'id');
    }
}
