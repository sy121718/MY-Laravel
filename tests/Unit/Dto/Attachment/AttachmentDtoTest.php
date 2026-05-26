<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\Attachment;

use App\Service\Attachment\Dto\UploadAttachmentDto;
use Tests\TestCase;

/**
 * Attachment DTO 测试
 */
class AttachmentDtoTest extends TestCase
{
    public function test_upload_attachment_dto_from_array(): void
    {
        $data = [
            'file_name' => 'test.jpg',
            'file_path' => '/uploads/test.jpg',
            'file_size' => 1024000,
            'file_type' => 'image',
            'mime_type' => 'image/jpeg',
            'storage_type' => 'local',
            'storage_path' => '/storage/uploads/test.jpg',
            'url' => 'https://example.com/storage/test.jpg',
            'md5' => 'abc123def456',
            'extra_info' => ['width' => 1920, 'height' => 1080],
            'category_id' => 1,
        ];

        $dto = UploadAttachmentDto::fromArray($data);

        $this->assertEquals('test.jpg', $dto->fileName);
        $this->assertEquals('/uploads/test.jpg', $dto->filePath);
        $this->assertEquals(1024000, $dto->fileSize);
        $this->assertEquals('image', $dto->fileType);
        $this->assertEquals('image/jpeg', $dto->mimeType);
        $this->assertEquals('local', $dto->storageType);
        $this->assertEquals('/storage/uploads/test.jpg', $dto->storagePath);
        $this->assertEquals('https://example.com/storage/test.jpg', $dto->url);
        $this->assertEquals('abc123def456', $dto->md5);
        $this->assertEquals(['width' => 1920, 'height' => 1080], $dto->extraInfo);
        $this->assertEquals(1, $dto->categoryId);
    }

    public function test_upload_attachment_dto_with_defaults(): void
    {
        $data = [
            'file_name' => 'simple.png',
            'file_path' => '/uploads/simple.png',
            'file_size' => 512000,
            'file_type' => 'image',
        ];

        $dto = UploadAttachmentDto::fromArray($data);

        $this->assertEquals('simple.png', $dto->fileName);
        $this->assertEquals('/uploads/simple.png', $dto->filePath);
        $this->assertEquals(512000, $dto->fileSize);
        $this->assertEquals('image', $dto->fileType);
        $this->assertEquals('local', $dto->storageType); // 默认值
        $this->assertNull($dto->mimeType);
        $this->assertNull($dto->storagePath);
        $this->assertNull($dto->url);
        $this->assertNull($dto->md5);
        $this->assertEquals([], $dto->extraInfo);
        $this->assertNull($dto->categoryId);
    }

    public function test_upload_attachment_dto_empty_extra_info(): void
    {
        $data = [
            'file_name' => 'test.pdf',
            'file_path' => '/uploads/test.pdf',
            'file_size' => 2048000,
            'file_type' => 'document',
            'extra_info' => [],
        ];

        $dto = UploadAttachmentDto::fromArray($data);

        $this->assertIsArray($dto->extraInfo);
        $this->assertEmpty($dto->extraInfo);
    }

    public function test_upload_attachment_dto_is_image(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'photo.jpg',
            filePath: '/uploads/photo.jpg',
            fileSize: 1024000,
            fileType: 'image'
        );

        $this->assertTrue($dto->isImage());
    }

    public function test_upload_attachment_dto_is_not_image(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'document.pdf',
            filePath: '/uploads/document.pdf',
            fileSize: 2048000,
            fileType: 'document'
        );

        $this->assertFalse($dto->isImage());
    }

    public function test_upload_attachment_dto_is_document(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'report.pdf',
            filePath: '/uploads/report.pdf',
            fileSize: 512000,
            fileType: 'document'
        );

        $this->assertTrue($dto->isDocument());
    }

    public function test_upload_attachment_dto_get_readable_size(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'test.jpg',
            filePath: '/uploads/test.jpg',
            fileSize: 2097152, // 2MB
            fileType: 'image'
        );

        $readableSize = $dto->getReadableSize();

        $this->assertIsString($readableSize);
        $this->assertStringContainsString('MB', $readableSize);
    }

    public function test_upload_attachment_dto_get_readable_size_bytes(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'small.jpg',
            filePath: '/uploads/small.jpg',
            fileSize: 512, // 512 bytes
            fileType: 'image'
        );

        $readableSize = $dto->getReadableSize();

        $this->assertIsString($readableSize);
        $this->assertStringContainsString('B', $readableSize);
    }

    public function test_upload_attachment_dto_get_readable_size_kb(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'medium.jpg',
            filePath: '/uploads/medium.jpg',
            fileSize: 5120, // 5KB
            fileType: 'image'
        );

        $readableSize = $dto->getReadableSize();

        $this->assertIsString($readableSize);
        $this->assertStringContainsString('KB', $readableSize);
    }

    public function test_upload_attachment_dto_to_array(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'arraytest.jpg',
            filePath: '/uploads/arraytest.jpg',
            fileSize: 2048000,
            fileType: 'image',
            mimeType: 'image/jpeg',
            storageType: 'oss',
            url: 'https://oss.example.com/arraytest.jpg'
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('arraytest.jpg', $array['fileName']);
        $this->assertEquals('/uploads/arraytest.jpg', $array['filePath']);
        $this->assertEquals(2048000, $array['fileSize']);
        $this->assertEquals('image', $array['fileType']);
        $this->assertEquals('image/jpeg', $array['mimeType']);
        $this->assertEquals('oss', $array['storageType']);
        $this->assertEquals('https://oss.example.com/arraytest.jpg', $array['url']);
    }

    public function test_upload_attachment_dto_different_storage_types(): void
    {
        $storageTypes = ['local', 'oss', 'qiniu', 'tencent'];

        foreach ($storageTypes as $type) {
            $dto = UploadAttachmentDto::fromArray([
                'file_name' => 'test.jpg',
                'file_path' => '/uploads/test.jpg',
                'file_size' => 1024000,
                'file_type' => 'image',
                'storage_type' => $type,
            ]);

            $this->assertEquals($type, $dto->storageType);
        }
    }

    public function test_upload_attachment_dto_video_file(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'video.mp4',
            filePath: '/uploads/video.mp4',
            fileSize: 10240000,
            fileType: 'video',
            mimeType: 'video/mp4'
        );

        $this->assertEquals('video', $dto->fileType);
        $this->assertEquals('video/mp4', $dto->mimeType);
        $this->assertFalse($dto->isImage());
        $this->assertFalse($dto->isDocument());
    }

    public function test_upload_attachment_dto_audio_file(): void
    {
        $dto = new UploadAttachmentDto(
            fileName: 'audio.mp3',
            filePath: '/uploads/audio.mp3',
            fileSize: 5120000,
            fileType: 'audio',
            mimeType: 'audio/mpeg'
        );

        $this->assertEquals('audio', $dto->fileType);
        $this->assertEquals('audio/mpeg', $dto->mimeType);
        $this->assertFalse($dto->isImage());
        $this->assertFalse($dto->isDocument());
    }
}
