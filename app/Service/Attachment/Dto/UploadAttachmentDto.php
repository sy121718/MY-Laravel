<?php
declare(strict_types=1);

namespace App\Service\Attachment\Dto;

use App\common\Dto\BaseDto;

/**
 * 上传附件 DTO
 *
 * 用于上传附件时的数据传输
 * 自动处理 snake_case ↔ camelCase 字段转换
 */
class UploadAttachmentDto extends BaseDto
{
    /**
     * 前端字段名 => 数据库字段名 映射
     *
     * @var array<string, string>
     */
    protected static array $fields = [
        'file_name' => 'file_name',
        'file_path' => 'file_path',
        'file_size' => 'file_size',
        'file_type' => 'file_type',
        'mime_type' => 'mime_type',
        'storage_type' => 'storage_type',
        'storage_path' => 'storage_path',
        'url' => 'url',
        'md5' => 'md5',
        'extra_info' => 'extra_info',
        'category_id' => 'category_id',
    ];

    /**
     * @param string $fileName 文件名
     * @param string $filePath 文件路径
     * @param int $fileSize 文件大小（字节）
     * @param string $fileType 文件类型：image/document/video/audio
     * @param string|null $mimeType MIME类型
     * @param string|null $extension 文件扩展名
     * @param string $storageType 存储类型：local/oss/qiniu/tencent
     * @param string|null $storagePath 存储路径
     * @param string|null $url 访问URL
     * @param string|null $md5 文件MD5值（用于去重）
     * @param array<string, mixed> $extraInfo 额外信息（JSON格式）
     * @param int|null $categoryId 所属分类ID
     */
    public function __construct(
        public readonly string $fileName,
        public readonly string $filePath,
        public readonly int $fileSize,
        public readonly string $fileType,
        public readonly ?string $mimeType = null,
        public readonly ?string $extension = null,
        public readonly string $storageType = 'local',
        public readonly ?string $storagePath = null,
        public readonly ?string $url = null,
        public readonly ?string $md5 = null,
        public readonly array $extraInfo = [],
        public readonly ?int $categoryId = null
    ) {}

    /**
     * 获取文件大小（可读格式）
     *
     * @return string
     */
    public function getReadableSize(): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $size = $this->fileSize;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }

    /**
     * 检查是否为图片
     *
     * @return bool
     */
    public function isImage(): bool
    {
        return $this->fileType === 'image';
    }

    /**
     * 检查是否为文档
     *
     * @return bool
     */
    public function isDocument(): bool
    {
        return $this->fileType === 'document';
    }
}
