<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Attachment;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use App\Service\Attachment\Upload;
use App\Models\Attachment\SysAttachmentModel;
use App\Models\FileCategory\SysFileCategoryModel;
use App\Service\Attachment\Dto\UploadAttachmentDto;

/**
 * 上传附件单元测试
 */
class UploadTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        // 创建测试用的分类数据（使用 DB::table 避免模型事件）
        DB::table('sys_file_category')->insertOrIgnore([
            [
                'id' => 3,
                'category_name' => '测试分类3',
                'category_code' => 'TEST003',
                'parent_id' => 0,
                'sort_order' => 3,
                'status' => 1,
                'create_by' => 1,
                'create_time' => now(),
            ],
            [
                'id' => 5,
                'category_name' => '测试分类5',
                'category_code' => 'TEST005',
                'parent_id' => 0,
                'sort_order' => 5,
                'status' => 1,
                'create_by' => 1,
                'create_time' => now(),
            ],
        ]);
    }

    /**
     * 测试上传附件成功
     */
    public function test_upload_attachment_success(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/2024/01/test.jpg',
            fileSize: 1024,
            fileType: 'image'
        );
        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertGreaterThan(0, $result['id']);

        $this->assertDatabaseHas('sys_attachment', [
            'file_name' => 'test.jpg',
            'file_path' => '/uploads/2024/01/test.jpg',
            'file_size' => 1024,
            'file_type' => 'image',
        ]);
    }

    /**
     * 测试上传附件 - 文件名为空
     */
    public function test_upload_attachment_empty_file_name_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('文件名不能为空');

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: '',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $action->handle($dto);
    }

    /**
     * 测试上传附件 - 文件名未提供
     */
    public function test_upload_attachment_missing_file_name_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('文件名不能为空');

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: '',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $action->handle($dto);
    }

    /**
     * 测试上传附件 - 文件路径为空
     */
    public function test_upload_attachment_empty_file_path_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('文件路径不能为空');

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '',
            fileSize: 0,
            fileType: 'image'
        );
        $action->handle($dto);
    }

    /**
     * 测试上传附件 - 文件路径未提供
     */
    public function test_upload_attachment_missing_file_path_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('文件路径不能为空');

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '',
            fileSize: 0,
            fileType: 'image'
        );
        $action->handle($dto);
    }

    /**
     * 测试上传附件 - 文件类型为空
     */
    public function test_upload_attachment_empty_file_type_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('文件类型不能为空');

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: ''
        );
        $action->handle($dto);
    }

    /**
     * 测试上传附件 - 文件类型未提供
     */
    public function test_upload_attachment_missing_file_type_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('文件类型不能为空');

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: ''
        );
        $action->handle($dto);
    }

    /**
     * 测试上传附件 - 带分类ID
     */
    public function test_upload_attachment_with_category_id(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileType: 'image',
            fileSize: 0,
            categoryId: 5
        );
        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals(5, $attachment->category_id);
    }

    /**
     * 测试上传附件 - 带MIME类型
     */
    public function test_upload_attachment_with_mime_type(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image',
            mimeType: 'image/jpeg'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('image/jpeg', $attachment->mime_type);
    }

    /**
     * 测试上传附件 - 带存储类型
     */
    public function test_upload_attachment_with_storage_type(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image',
            storageType: 'oss'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('oss', $attachment->storage_type);
    }

    /**
     * 测试上传附件 - 默认存储类型为local
     */
    public function test_upload_attachment_default_storage_type_is_local(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('local', $attachment->storage_type);
    }

    /**
     * 测试上传附件 - 带存储路径
     */
    public function test_upload_attachment_with_storage_path(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image',
            storagePath: 'bucket/path/test.jpg'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('bucket/path/test.jpg', $attachment->storage_path);
    }

    /**
     * 测试上传附件 - 带URL
     */
    public function test_upload_attachment_with_url(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image',
            url: 'https://example.com/test.jpg'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('https://example.com/test.jpg', $attachment->url);
    }

    /**
     * 测试上传附件 - 带MD5
     */
    public function test_upload_attachment_with_md5(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image',
            md5: 'abc123def456'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('abc123def456', $attachment->md5);
    }

    /**
     * 测试上传附件 - 带额外信息
     */
    public function test_upload_attachment_with_extra_info(): void
    {
        $extraInfo = ['width' => 1920, 'height' => 1080];

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image',
            extraInfo: $extraInfo
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals($extraInfo, $attachment->extra_info);
    }

    /**
     * 测试上传附件 - 带状态
     */
    public function test_upload_attachment_with_status(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals(1, $attachment->status);
    }

    /**
     * 测试上传附件 - 默认状态为1
     */
    public function test_upload_attachment_default_status_is_one(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals(1, $attachment->status);
    }

    /**
     * 测试上传附件 - 在事务中执行
     */
    public function test_upload_attachment_in_transaction(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_attachment', [
            'file_name' => 'test.jpg',
        ]);
    }

    /**
     * 测试上传附件 - 所有字段
     */
    public function test_upload_attachment_with_all_fields(): void
    {
        $extraInfo = ['width' => 1920, 'height' => 1080];

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            categoryId: 3,
            fileName: 'test.jpg',
            filePath: '/uploads/2024/01/test.jpg',
            fileSize: 2048576,
            fileType: 'image',
            mimeType: 'image/jpeg',
            storageType: 'oss',
            storagePath: 'mybucket/uploads/test.jpg',
            url: 'https://cdn.example.com/test.jpg',
            md5: 'd41d8cd98f00b204e9800998ecf8427e',
            extraInfo: $extraInfo
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals(3, $attachment->category_id);
        $this->assertEquals('test.jpg', $attachment->file_name);
        $this->assertEquals('/uploads/2024/01/test.jpg', $attachment->file_path);
        $this->assertEquals(2048576, $attachment->file_size);
        $this->assertEquals('image', $attachment->file_type);
        $this->assertEquals('image/jpeg', $attachment->mime_type);
        $this->assertEquals('oss', $attachment->storage_type);
        $this->assertEquals('mybucket/uploads/test.jpg', $attachment->storage_path);
        $this->assertEquals('https://cdn.example.com/test.jpg', $attachment->url);
        $this->assertEquals('d41d8cd98f00b204e9800998ecf8427e', $attachment->md5);
        $this->assertEquals($extraInfo, $attachment->extra_info);
        $this->assertEquals(1, $attachment->status);
    }

    /**
     * 测试上传附件 - 文件大小为0
     */
    public function test_upload_attachment_with_zero_file_size(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'empty.txt',
            filePath: '/uploads/empty.txt',
            fileSize: 0,
            fileType: 'document'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals(0, $attachment->file_size);
    }

    /**
     * 测试上传附件 - 大文件
     */
    public function test_upload_attachment_with_large_file_size(): void
    {
        $largeFileSize = 100 * 1024 * 1024; // 100MB

        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'large.zip',
            filePath: '/uploads/large.zip',
            fileSize: $largeFileSize,
            fileType: 'archive'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals($largeFileSize, $attachment->file_size);
    }

    /**
     * 测试上传附件 - 特殊字符文件名
     */
    public function test_upload_attachment_with_special_chars_in_filename(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test@#$%文件名.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('test@#$%文件名.jpg', $attachment->file_name);
    }

    /**
     * 测试上传附件 - 中文文件名
     */
    public function test_upload_attachment_with_chinese_filename(): void
    {
        $action = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: '测试图片.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 0,
            fileType: 'image'
        );
        $result = $action->handle($dto);

        $attachment = SysAttachmentModel::find($result['id']);
        $this->assertEquals('测试图片.jpg', $attachment->file_name);
    }
}
