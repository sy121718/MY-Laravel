<?php
declare(strict_types=1);

namespace App\Service\Attachment\Dto;

use App\common\Dto\BaseDto;

/**
 * 更新附件 DTO
 *
 * 用于更新附件时的数据传输
 * 严格模式：必须明确定义所有字段映射关系
 */
class UpdateAttachmentDto extends BaseDto
{
    /**
     * 字段映射：前端字段 → 数据库字段
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'id' => 'id',
        'file_name' => 'file_name',
        'file_type' => 'file_type',
        'storage_type' => 'storage_type',
        'status' => 'status',
        'category_id' => 'category_id',
        'mime_type' => 'mime_type',
        'extension' => 'extension',
        'storage_path' => 'storage_path',
        'url' => 'url',
        'extra_info' => 'extra_info',
    ];

    /**
     * @param int $id 附件ID
     * @param string|null $fileName 文件名
     * @param string|null $fileType 文件类型
     * @param string|null $storageType 存储类型
     * @param int|null $status 状态
     * @param int|null $categoryId 所属分类ID
     * @param string|null $mimeType MIME类型
     * @param string|null $extension 文件扩展名
     * @param string|null $storagePath 存储路径
     * @param string|null $url 访问URL
     * @param array<string, mixed>|null $extraInfo 额外信息
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $fileName = null,
        public readonly ?string $fileType = null,
        public readonly ?string $storageType = null,
        public readonly ?int $status = null,
        public readonly ?int $categoryId = null,
        public readonly ?string $mimeType = null,
        public readonly ?string $extension = null,
        public readonly ?string $storagePath = null,
        public readonly ?string $url = null,
        public readonly ?array $extraInfo = null
    ) {}
}
