<?php
declare(strict_types=1);

namespace App\Models\Attachment;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use App\Models\FileCategory\SysFileCategoryModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 附件模型
 * 对应表：sys_attachment
 *
 * @property int $id ID
 * @property int|null $category_id 文件分类ID
 * @property string $file_name 文件名
 * @property string $file_path 文件路径
 * @property int $file_size 文件大小（字节）
 * @property string $file_type 文件类型
 * @property string|null $mime_type MIME类型
 * @property string|null $extension 文件扩展名
 * @property string $storage_type 存储类型 local/oss/oss-cdn
 * @property string|null $storage_path 存储路径
 * @property string|null $url 访问URL
 * @property string|null $md5 文件MD5
 * @property array $extra_info 额外信息（JSON）
 * @property int $download_count 下载次数
 * @property int $status 状态 0=禁用,1=启用
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysAttachmentModel extends BaseModel
{
    use HasFactory;

    protected $table = 'sys_attachment';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'category_id',
        'file_name',
        'file_path',
        'file_size',
        'file_type',
        'mime_type',
        'extension',
        'storage_type',
        'storage_path',
        'url',
        'md5',
        'extra_info',
        'download_count',
        'status',
        'create_by',
        'update_by',
    ];

    // JSON 字段自动转换
    protected $casts = [
        'category_id' => 'integer',
        'file_size' => 'integer',
        'download_count' => 'integer',
        'extra_info' => 'array',
        'status' => 'integer',
    ];

    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = [
        'category_id', 'file_type', 'storage_type', 'status'
    ];

    // 模糊搜索字段白名单（用于 whereAny）
    protected array $searchableFields = [
        'file_name', 'mime_type'
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
        'id', 'file_name', 'file_size', 'file_type', 'status', 'create_time', 'update_time'
    ];


    // ==================== 关联关系定义 ====================

    /**
     * 文件分类
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(SysFileCategoryModel::class, 'category_id', 'id');
    }

    /**
     * 上传者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 更新者
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
