<?php
declare(strict_types=1);

namespace App\Utils\Tools;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 文件上传工具类
 */
class FileUpload
{
    /**
     * 图片类型配置
     */
    private const IMAGE_TYPES = [
        'avatar' => '头像',
        'banner' => '横幅',
        'product' => '商品',
        'article' => '文章',
        'common' => '通用',
    ];

    /**
     * 允许的图片扩展名
     */
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];

    /**
     * 允许的文档扩展名
     */
    private const ALLOWED_DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];

    /**
     * 允许的视频扩展名
     */
    private const ALLOWED_VIDEO_EXTENSIONS = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'mkv'];

    /**
     * 允许的音频扩展名
     */
    private const ALLOWED_AUDIO_EXTENSIONS = ['mp3', 'wav', 'ogg', 'aac', 'flac'];

    /**
     * 上传图片（简化版）
     * 
     * @param UploadedFile $file 上传的文件
     * @param string $type 图片类型 (avatar, banner, product, article, common)
     * @return array ['path' => string, 'url' => string, 'filename' => string, ...]
     */
    public static function uploadImage(UploadedFile $file, string $type = 'common'): array
    {
        // 验证图片类型
        if (!isset(self::IMAGE_TYPES[$type])) {
            paramError("不支持的图片类型: {$type}");
        }

        // 构建图片目录: images/{type}
        $directory = "images/{$type}";

        // 调用基础上传方法
        return self::uploadFile(
            file: $file,
            directory: $directory,
            allowedExtensions: self::ALLOWED_IMAGE_EXTENSIONS,
            disk: 'public_direct',
            maxSize: 5120
        );
    }

    /**
     * 上传文档
     * 
     * @param UploadedFile $file 上传的文件
     * @param string $directory 存储目录
     * @param string|null $disk 存储磁盘
     * @param int $maxSize 最大文件大小(KB) (默认 10MB)
     * @return array
     */
    public static function uploadDocument(
        UploadedFile $file,
        string $directory = 'documents',
        ?string $disk = 'public',
        int $maxSize = 10240
    ): array {
        return self::uploadFile(
            file: $file,
            directory: $directory,
            allowedExtensions: self::ALLOWED_DOCUMENT_EXTENSIONS,
            disk: $disk,
            maxSize: $maxSize
        );
    }

    /**
     * 上传视频
     * 
     * @param UploadedFile $file 上传的文件
     * @param string $directory 存储目录
     * @param string|null $disk 存储磁盘
     * @param int $maxSize 最大文件大小(KB) (默认 50MB)
     * @return array
     */
    public static function uploadVideo(
        UploadedFile $file,
        string $directory = 'videos',
        ?string $disk = 'public',
        int $maxSize = 51200
    ): array {
        return self::uploadFile(
            file: $file,
            directory: $directory,
            allowedExtensions: self::ALLOWED_VIDEO_EXTENSIONS,
            disk: $disk,
            maxSize: $maxSize
        );
    }

    /**
     * 上传音频
     * 
     * @param UploadedFile $file 上传的文件
     * @param string $directory 存储目录
     * @param string|null $disk 存储磁盘
     * @param int $maxSize 最大文件大小(KB) (默认 10MB)
     * @return array
     */
    public static function uploadAudio(
        UploadedFile $file,
        string $directory = 'audios',
        ?string $disk = 'public',
        int $maxSize = 10240
    ): array {
        return self::uploadFile(
            file: $file,
            directory: $directory,
            allowedExtensions: self::ALLOWED_AUDIO_EXTENSIONS,
            disk: $disk,
            maxSize: $maxSize
        );
    }

    /**
     * 基础文件上传方法
     * 
     * @param UploadedFile $file 上传的文件
     * @param string $directory 存储目录
     * @param array $allowedExtensions 允许的扩展名
     * @param string|null $disk 存储磁盘
     * @param int $maxSize 最大文件大小(KB)
     * @return array ['path' => string, 'url' => string, 'filename' => string, ...]
     */
    public static function uploadFile(
        UploadedFile $file,
        string $directory,
        array $allowedExtensions = [],
        ?string $disk = 'public',
        int $maxSize = 5120
    ): array {
        // 验证文件是否有效
        if (!$file->isValid()) {
            paramError('文件上传失败');
        }

        // 获取文件扩展名
        $extension = strtolower($file->getClientOriginalExtension());

        // 验证文件扩展名
        if (!empty($allowedExtensions) && !in_array($extension, $allowedExtensions)) {
            paramError("不支持的文件类型: {$extension}，允许的类型: " . implode(', ', $allowedExtensions));
        }

        // 验证文件大小 (KB)
        $fileSizeKB = $file->getSize() / 1024;
        if ($fileSizeKB > $maxSize) {
            $maxSizeMB = round($maxSize / 1024, 2);
            $fileSizeMB = round($fileSizeKB / 1024, 2);
            paramError("文件大小超出限制: {$fileSizeMB}MB，最大允许: {$maxSizeMB}MB");
        }

        // 生成唯一文件名: 日期/时间戳_随机字符串.扩展名
        $date = date('Y-m-d');
        $timestamp = time();
        $randomString = Str::random(8);
        $filename = "{$timestamp}_{$randomString}.{$extension}";

        // 完整路径: directory/日期/filename
        $path = "{$directory}/{$date}/{$filename}";

        // 存储文件
        $storedPath = Storage::disk($disk)->putFileAs(
            "{$directory}/{$date}",
            $file,
            $filename
        );

        if (!$storedPath) {
            paramError('文件存储失败');
        }

        // 生成完整的后端访问URL
 $url = request()->getSchemeAndHttpHost() . '/storage/' . $storedPath;
        return [
            'path' => $storedPath,
            'url' => $url,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'extension' => $extension,
        ];
    }

    /**
     * 删除文件
     * 
     * @param string $path 文件路径
     * @param string|null $disk 存储磁盘
     * @return bool
     */
    public static function deleteFile(string $path, ?string $disk = 'public'): bool
    {
        try {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->delete($path);
            }
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 获取支持的图片类型列表
     * 
     * @return array
     */
    public static function getImageTypes(): array
    {
        return self::IMAGE_TYPES;
    }

    /**
     * 获取允许的图片扩展名
     * 
     * @return array
     */
    public static function getAllowedImageExtensions(): array
    {
        return self::ALLOWED_IMAGE_EXTENSIONS;
    }
}
