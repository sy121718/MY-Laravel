<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Notice;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Notice\Create;
use App\Service\Notice\Dto\CreateNoticeDto;
use App\Models\Notice\NoticeModel;

/**
 * Notice Create 单元测试
 */
class CreateTest extends TestCase
{

    /**
     * 测试创建通知 - 成功场景
     */
    public function test_create_notice_success(): void
    {
        $action = app(Create::class);
        $dto = new CreateNoticeDto(
            title: '测试通知标题',
            content: '这是测试通知的内容',
            noticeType: 1,
            isTop: 0,
            isPopup: 1,
            status: 0,
            expireTime: (string)((now()->addWeek()->timestamp) * 1000)
        );

        $result = $action->handle($dto);

        $this->assertIsInt($result);
        $this->assertDatabaseHas('notice', [
            'title' => '测试通知标题',
            'content' => '这是测试通知的内容',
            'notice_type' => 1,
            'status' => 0,
        ]);
    }

    /**
     * 测试创建通知 - 紧急通知类型
     */
    public function test_create_urgent_notice_success(): void
    {
        $action = app(Create::class);
        $dto = new CreateNoticeDto(
            title: '紧急通知',
            content: '这是紧急通知内容',
            noticeType: 3,
            isTop: 1,
            isPopup: 1,
            status: 0
        );

        $result = $action->handle($dto);

        $this->assertIsInt($result);
        $this->assertDatabaseHas('notice', [
            'title' => '紧急通知',
            'notice_type' => 3,
            'is_top' => 1,
            'is_popup' => 1,
        ]);
    }

    /**
     * 测试创建通知 - 创建成功并持久化
     */
    public function test_create_notice_persists_to_database(): void
    {
        $action = app(Create::class);

        $dto = new CreateNoticeDto(
            title: '持久化测试通知',
            content: '测试数据持久化',
            noticeType: 1,
            status: 0
        );

        $result = $action->handle($dto);

        // 验证返回ID
        $this->assertIsInt($result);
        // 验证数据已持久化到数据库
        $this->assertDatabaseHas('notice', [
            'title' => '持久化测试通知',
            'content' => '测试数据持久化',
        ]);
    }

    /**
     * 测试创建通知 - 带过期时间
     */
    public function test_create_notice_with_expire_time(): void
    {
        $action = app(Create::class);
        $expireTime = (string)(now()->addMonth()->timestamp * 1000);

        $dto = new CreateNoticeDto(
            title: '带过期时间的通知',
            content: '测试过期时间',
            noticeType: 2,
            expireTime: $expireTime,
            status: 0
        );

        $result = $action->handle($dto);

        $this->assertIsInt($result);
        $notice = NoticeModel::find($result);
        $this->assertNotNull($notice);
        // 验证过期时间被正确设置（转换为 datetime，忽略毫秒部分）
        $expectedDatetime = date('Y-m-d H:i:s', (int)$expireTime / 1000);
        $this->assertStringContainsString($expectedDatetime, $notice->expire_time);
    }

    /**
     * 测试创建通知 - 最小字段
     */
    public function test_create_notice_with_minimal_fields(): void
    {
        $action = app(Create::class);
        $dto = new CreateNoticeDto(
            title: '最小字段通知',
            content: '测试最小字段',
            noticeType: 1,
            status: 0
        );

        $result = $action->handle($dto);

        $this->assertIsInt($result);
        $this->assertDatabaseHas('notice', [
            'title' => '最小字段通知',
        ]);
    }

    /**
     * 测试创建通知 - 不同类型的通知
     */
    public function test_create_different_notice_types(): void
    {
        $action = app(Create::class);
        $types = [1, 2, 3];

        foreach ($types as $type) {
            $dto = new CreateNoticeDto(
                title: "{$type}通知",
                content: "{$type}通知内容",
                noticeType: $type,
                status: 0
            );

            $result = $action->handle($dto);
            $this->assertIsInt($result);
            $this->assertDatabaseHas('notice', [
                'title' => "{$type}通知",
                'notice_type' => $type,
            ]);
        }
    }
}
