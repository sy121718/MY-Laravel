<?php

use App\Utils\Tools\FileUpload;
use Illuminate\Http\UploadedFile;

if (!function_exists('upload_image')) {
    /**
     * 上传图片的快捷函数
     * 
     * @param UploadedFile $file 上传的文件
     * @param string $type 图片类型 (avatar, banner, product, article, common)
     * @param string|null $disk 存储磁盘
     * @param int $maxSize 最大文件大小(KB)
     * @return array
     */
    function upload_image(
        UploadedFile $file,
        string $type = 'common',
        ?string $disk = 'public',
        int $maxSize = 5120
    ): array {
        return FileUpload::uploadImage($file, $type, $disk, $maxSize);
    }
}

if (!function_exists('upload_file')) {
    /**
     * 上传文件的快捷函数
     * 
     * @param UploadedFile $file 上传的文件
     * @param string $directory 存储目录
     * @param array $allowedExtensions 允许的扩展名
     * @param string|null $disk 存储磁盘
     * @param int $maxSize 最大文件大小(KB)
     * @return array
     */
    function upload_file(
        UploadedFile $file,
        string $directory,
        array $allowedExtensions = [],
        ?string $disk = 'public',
        int $maxSize = 5120
    ): array {
        return FileUpload::uploadFile($file, $directory, $allowedExtensions, $disk, $maxSize);
    }
}

if (!function_exists('delete_file')) {
    /**
     * 删除文件的快捷函数
     * 
     * @param string $path 文件路径
     * @param string|null $disk 存储磁盘
     * @return bool
     */
    function delete_file(string $path, ?string $disk = 'public'): bool
    {
        return FileUpload::deleteFile($path, $disk);
    }
}
