<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Attachment;

use Tests\TestCase;
use App\Service\Attachment\Upload;
use App\Service\Attachment\Delete;
use App\Service\Attachment\Dto\UploadAttachmentDto;
use App\Models\Attachment\SysAttachmentModel;

class DeleteTest extends TestCase
{
    private int $testAttachmentId;

    protected function setUp(): void
    {
        parent::setUp();

        // 创建测试附件
        $uploadAction = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test_delete_' . rand(1000, 9999) . '.pdf',
            filePath: 'uploads/test.pdf',
            fileSize: 1024,
            fileType: 'document',
            mimeType: 'application/pdf',
            storageType: 'local',
            storagePath: 'uploads/test.pdf',
            url: 'http://example.com/test.pdf',
        );
        $result = $uploadAction->handle($dto);
        $this->testAttachmentId = $result['id'];
    }

    public function test_handle_success(): void
    {
        $action = app(Delete::class);
        $result = $action->handle($this->testAttachmentId);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_attachment', [
            'id' => $this->testAttachmentId,
        ]);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('附件不存在');

        $action = app(Delete::class);
        $action->handle(999999);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('附件不存在');

        $action = app(Delete::class);
        $action->handle(0);
    }

    public function test_handle_delete_multiple_attachments(): void
    {
        $uploadAction = app(Upload::class);
        $deleteAction = app(Delete::class);

        $dto1 = new UploadAttachmentDto(
            fileName: 'delete1.pdf',
            filePath: 'uploads/delete1.pdf',
            fileSize: 1024,
            fileType: 'document',
            mimeType: 'application/pdf',
            storageType: 'local',
        );
        $result1 = $uploadAction->handle($dto1);

        $dto2 = new UploadAttachmentDto(
            fileName: 'delete2.pdf',
            filePath: 'uploads/delete2.pdf',
            fileSize: 2048,
            fileType: 'document',
            mimeType: 'application/pdf',
            storageType: 'local',
        );
        $result2 = $uploadAction->handle($dto2);

        $deleteAction->handle($result1['id']);
        $deleteAction->handle($result2['id']);

        $this->assertDatabaseMissing('sys_attachment', ['id' => $result1['id']]);
        $this->assertDatabaseMissing('sys_attachment', ['id' => $result2['id']]);
    }

    public function test_handle_deletes_independently(): void
    {
        $uploadAction = app(Upload::class);
        $deleteAction = app(Delete::class);

        $dto = new UploadAttachmentDto(
            fileName: 'keep.pdf',
            filePath: 'uploads/keep.pdf',
            fileSize: 512,
            fileType: 'document',
            mimeType: 'application/pdf',
            storageType: 'local',
        );
        $keepResult = $uploadAction->handle($dto);

        $deleteAction->handle($this->testAttachmentId);

        $this->assertDatabaseMissing('sys_attachment', ['id' => $this->testAttachmentId]);
        $this->assertDatabaseHas('sys_attachment', ['id' => $keepResult['id']]);
    }
}
