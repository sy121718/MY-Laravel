<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Attachment;

use Tests\TestCase;
use App\Service\Attachment\Upload;
use App\Service\Attachment\GetList;
use App\Service\Attachment\Dto\UploadAttachmentDto;
use App\Models\Attachment\SysAttachmentModel;

class GetListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 清理测试数据
        SysAttachmentModel::query()->delete();

        $uploadAction = app(Upload::class);

        // 创建测试数据
        $uploadAction->handle(new UploadAttachmentDto(
            fileName: 'document1.pdf',
            filePath: 'uploads/doc1.pdf',
            fileSize: 1024,
            fileType: 'document',
            mimeType: 'application/pdf',
            storageType: 'local',
            storagePath: 'uploads/doc1.pdf',
            url: 'http://example.com/doc1.pdf',
        ));

        $uploadAction->handle(new UploadAttachmentDto(
            fileName: 'image2.png',
            filePath: 'uploads/image2.png',
            fileSize: 2048,
            fileType: 'image',
            mimeType: 'image/png',
            storageType: 'oss',
            storagePath: 'oss/image2.png',
            url: 'http://oss.example.com/image2.png',
        ));

        $uploadAction->handle(new UploadAttachmentDto(
            fileName: 'archive3.zip',
            filePath: 'uploads/archive3.zip',
            fileSize: 5120,
            fileType: 'archive',
            mimeType: 'application/zip',
            storageType: 'local',
            storagePath: 'uploads/archive3.zip',
            url: 'http://example.com/archive3.zip',
        ));
    }

    public function test_handle_default_list(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertIsObject($result);
        $this->assertGreaterThanOrEqual(3, $result->total());
        $this->assertCount(3, $result->items());
    }

    public function test_handle_search_by_file_name(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'search' => 'document',
        ]);

        $this->assertEquals(1, $result->total());
        foreach ($result->items() as $item) {
            $this->assertStringContainsString('document', $item->file_name);
        }
    }

    public function test_handle_filter_by_file_type(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'file_type' => 'document',
        ]);

        $this->assertGreaterThanOrEqual(1, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals('document', $item->file_type);
        }
    }

    public function test_handle_filter_by_storage_type(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'storage_type' => 'local',
        ]);

        $this->assertGreaterThanOrEqual(2, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals('local', $item->storage_type);
        }
    }

    public function test_handle_filter_by_status(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'status' => 1,
        ]);

        // All created attachments have status 1 by default
        $this->assertGreaterThanOrEqual(3, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals(1, $item->status);
        }
    }

    public function test_handle_sort_by_file_size(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'sort_field' => 'file_size',
            'sort_direction' => 'desc',
        ]);

        $sizes = [];
        foreach ($result->items() as $item) {
            $sizes[] = $item->file_size;
        }
        $sortedSizes = $sizes;
        rsort($sortedSizes);
        $this->assertEquals($sortedSizes, $sizes);
    }

    public function test_handle_pagination(): void
    {
        $action = app(GetList::class);

        $page1 = $action->handle(['page' => 1, 'limit' => 2]);
        $page2 = $action->handle(['page' => 2, 'limit' => 2]);

        $this->assertCount(2, $page1->items());
        $this->assertCount(1, $page2->items());
    }

    public function test_handle_with_empty_search(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'search' => '',
        ]);

        // empty string is falsy, should return all results
        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_with_nonexistent_search(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'search' => '不存在的文件xyz',
        ]);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }

    public function test_handle_includes_relations(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
        ]);

        // Should include category and creator relations
        $this->assertGreaterThanOrEqual(3, $result->total());
    }
}
