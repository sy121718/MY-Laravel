<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Attachment;

use Tests\TestCase;
use App\Service\Attachment\Upload;
use App\Service\Attachment\Update;
use App\Service\Attachment\Dto\UpdateAttachmentDto;
use App\Service\Attachment\Dto\UploadAttachmentDto;
use App\Models\Attachment\SysAttachmentModel;
use App\Models\FileCategory\SysFileCategoryModel;

class UpdateTest extends TestCase
{
    private int $testAttachmentId;
    private int $testCategoryId;

    protected function setUp(): void
    {
        parent::setUp();

        // 创建测试分类 (使用 insertOrIgnore 避免重复)
        $categoryCode = 'test_cat_' . rand(1000, 9999);
        SysFileCategoryModel::insertOrIgnore([
            'category_name' => '测试分类',
            'category_code' => $categoryCode,
            'parent_id' => 0,
            'sort_order' => 1,
            'status' => 1,
            'create_time' => now(),
        ]);
        $this->testCategoryId = SysFileCategoryModel::where('category_code', $categoryCode)->value('id');

        // 创建测试附件
        $uploadAction = app(Upload::class);
        $dto = new UploadAttachmentDto(
            fileName: 'test_update_' . rand(1000, 9999) . '.pdf',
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
        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: $this->testAttachmentId,
            fileName: 'updated.pdf',
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result);
        $this->assertEquals('updated.pdf', $result['file_name']);
        $this->assertEquals('document', $result['file_type']); // 保持原值
    }

    public function test_handle_with_category_id(): void
    {
        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: $this->testAttachmentId,
            categoryId: $this->testCategoryId,
        );

        $result = $action->handle($dto);

        $this->assertEquals($this->testCategoryId, $result['category_id']);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('附件不存在');

        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: 999999,
            fileName: 'test.pdf',
        );
        $action->handle($dto);
    }

    public function test_handle_with_invalid_category_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('文件分类不存在');

        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: $this->testAttachmentId,
            categoryId: 999999,
        );
        $action->handle($dto);
    }

    public function test_handle_partial_update(): void
    {
        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: $this->testAttachmentId,
            status: 0,
        );

        $result = $action->handle($dto);

        $this->assertEquals(0, $result['status']);
        // file_name should keep original value
        $this->assertStringContainsString('test_update_', $result['file_name']);
    }

    public function test_handle_update_multiple_fields(): void
    {
        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: $this->testAttachmentId,
            fileName: 'multi_update.pdf',
            fileType: 'document',
            status: 0,
        );

        $result = $action->handle($dto);

        $this->assertEquals('multi_update.pdf', $result['file_name']);
        $this->assertEquals('document', $result['file_type']);
        $this->assertEquals(0, $result['status']);
    }

    public function test_handle_update_with_extra_info(): void
    {
        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: $this->testAttachmentId,
            extraInfo: ['key' => 'value', 'test' => true],
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result['extra_info']);
        $this->assertEquals(['key' => 'value', 'test' => true], $result['extra_info']);
    }

    public function test_handle_update_time_is_set(): void
    {
        $action = app(Update::class);
        $dto = new UpdateAttachmentDto(
            id: $this->testAttachmentId,
            fileName: 'time_test.pdf',
        );

        sleep(1);
        $result = $action->handle($dto);

        $this->assertNotNull($result['update_time']);
    }
}
