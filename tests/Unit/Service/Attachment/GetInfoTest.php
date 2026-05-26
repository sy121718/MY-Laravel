<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Attachment;

use Tests\TestCase;
use App\Service\Attachment\Upload;
use App\Service\Attachment\GetInfo;
use App\Service\Attachment\Dto\UploadAttachmentDto;
use App\Models\Attachment\SysAttachmentModel;

class GetInfoTest extends TestCase
{
    private int $testAttachmentId;

    protected function setUp(): void
    {
        parent::setUp();

        // 创建测试附件
        $uploadAction = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test_info_' . rand(1000, 9999) . '.pdf',
            filePath: 'uploads/test.pdf',
            fileSize: 1024,
            fileType: 'document',
            mimeType: 'application/pdf',
            md5: 'abc123',
            storageType: 'local',
            storagePath: 'uploads/test.pdf',
            url: 'http://example.com/test.pdf',
        );
        $result = $uploadAction->handle($dto);
        $this->testAttachmentId = $result['id'];
    }

    public function test_handle_success(): void
    {
        $action = app(GetInfo::class);
        $result = $action->handle($this->testAttachmentId);

        $this->assertIsArray($result);
        $this->assertEquals($this->testAttachmentId, $result['id']);
        $this->assertStringContainsString('test_info_', $result['file_name']);
        $this->assertEquals(1024, $result['file_size']);
        $this->assertArrayHasKey('category', $result);
        $this->assertArrayHasKey('creator', $result);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('附件不存在');

        $action = app(GetInfo::class);
        $action->handle(999999);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('附件不存在');

        $action = app(GetInfo::class);
        $action->handle(0);
    }

    public function test_handle_includes_category(): void
    {
        $action = app(GetInfo::class);
        $result = $action->handle($this->testAttachmentId);

        $this->assertArrayHasKey('category', $result);
        // category may be null if not assigned
    }

    public function test_handle_includes_creator(): void
    {
        $action = app(GetInfo::class);
        $result = $action->handle($this->testAttachmentId);

        $this->assertArrayHasKey('creator', $result);
        // creator may be null in test environment
    }

    public function test_handle_includes_all_fields(): void
    {
        $action = app(GetInfo::class);
        $result = $action->handle($this->testAttachmentId);

        $expectedFields = [
            'id', 'file_name', 'file_size', 'file_type', 'storage_type',
            'storage_path', 'url', 'mime_type', 'md5', 'status',
            'create_time', 'update_time'
        ];

        foreach ($expectedFields as $field) {
            $this->assertArrayHasKey($field, $result);
        }
    }
}
