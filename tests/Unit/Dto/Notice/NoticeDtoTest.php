<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\Notice;

use App\Service\Notice\Dto\CreateNoticeDto;
use App\Service\Notice\Dto\SetTargetsDto;
use App\Service\Notice\Dto\BatchPushToUsersDto;
use Tests\TestCase;

/**
 * Notice DTO 测试
 */
class NoticeDtoTest extends TestCase
{
    public function test_create_notice_dto_from_array(): void
    {
        $data = [
            'title' => 'Test Notice',
            'content' => 'Test notice content',
            'notice_type' => 2,
            'is_top' => 1,
            'is_popup' => 1,
            'publish_time' => '2024-01-01 00:00:00',
            'expire_time' => '2024-12-31 23:59:59',
            'status' => 1,
        ];

        $dto = CreateNoticeDto::fromArray($data);

        $this->assertEquals('Test Notice', $dto->title);
        $this->assertEquals('Test notice content', $dto->content);
        $this->assertEquals(2, $dto->noticeType);
        $this->assertEquals(1, $dto->isTop);
        $this->assertEquals(1, $dto->isPopup);
        $this->assertEquals('2024-01-01 00:00:00', $dto->publishTime);
        $this->assertEquals('2024-12-31 23:59:59', $dto->expireTime);
        $this->assertEquals(1, $dto->status);
    }

    public function test_create_notice_dto_with_defaults(): void
    {
        $data = [
            'title' => 'Simple Notice',
        ];

        $dto = CreateNoticeDto::fromArray($data);

        $this->assertEquals('Simple Notice', $dto->title);
        $this->assertNull($dto->content);
        $this->assertEquals(1, $dto->noticeType); // 默认值
        $this->assertEquals(0, $dto->isTop); // 默认值
        $this->assertEquals(0, $dto->isPopup); // 默认值
        $this->assertEquals(0, $dto->status); // 默认值
    }

    public function test_set_targets_dto_from_array(): void
    {
        $data = [
            'notice_id' => 10,
            'target_type' => 2,
            'target_ids' => [100, 200, 300],
        ];

        $dto = SetTargetsDto::fromArray($data);

        $this->assertEquals(10, $dto->noticeId);
        $this->assertEquals(2, $dto->targetType);
        $this->assertEquals([100, 200, 300], $dto->targetIds);
    }

    public function test_set_targets_dto_empty_target_ids(): void
    {
        $data = [
            'notice_id' => 10,
            'target_type' => 1,
        ];

        $dto = SetTargetsDto::fromArray($data);

        $this->assertEquals(10, $dto->noticeId);
        $this->assertEquals(1, $dto->targetType);
        $this->assertEquals([], $dto->targetIds);
    }

    public function test_batch_push_to_users_dto_from_array(): void
    {
        $data = [
            'notice_id' => 5,
            'user_ids' => [1, 2, 3, 4, 5],
        ];

        $dto = BatchPushToUsersDto::fromArray($data);

        $this->assertEquals(5, $dto->noticeId);
        $this->assertEquals([1, 2, 3, 4, 5], $dto->userIds);
    }

    public function test_batch_push_to_users_dto_count(): void
    {
        $data = [
            'notice_id' => 5,
            'user_ids' => [1, 2, 3, 4, 5],
        ];

        $dto = BatchPushToUsersDto::fromArray($data);

        $this->assertEquals(5, $dto->count());
    }

    public function test_batch_push_to_users_dto_is_empty(): void
    {
        $data = [
            'notice_id' => 5,
            'user_ids' => [],
        ];

        $dto = BatchPushToUsersDto::fromArray($data);

        $this->assertTrue($dto->isEmpty());
        $this->assertEquals(0, $dto->count());
    }

    public function test_batch_push_to_users_dto_not_empty(): void
    {
        $data = [
            'notice_id' => 5,
            'user_ids' => [1, 2],
        ];

        $dto = BatchPushToUsersDto::fromArray($data);

        $this->assertFalse($dto->isEmpty());
        $this->assertEquals(2, $dto->count());
    }

    public function test_batch_push_to_users_dto_with_id_key(): void
    {
        // 测试使用 'id' 作为 notice_id 的情况
        $data = [
            'id' => 5,
            'user_ids' => [1, 2],
        ];

        $dto = BatchPushToUsersDto::fromArray($data);

        $this->assertEquals(5, $dto->noticeId);
    }

    public function test_create_notice_dto_to_array(): void
    {
        $dto = new CreateNoticeDto(
            title: 'Array Test',
            content: 'Test content',
            noticeType: 3,
            status: 1
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('Array Test', $array['title']);
        $this->assertEquals('Test content', $array['content']);
        $this->assertEquals(3, $array['noticeType']);
        $this->assertEquals(1, $array['status']);
    }
}
