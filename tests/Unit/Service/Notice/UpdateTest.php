<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Notice;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Notice\Update;
use App\Service\Notice\Dto\UpdateNoticeDto;
use App\Models\Notice\NoticeModel;

/**
 * Notice Update 单元测试
 */
class UpdateTest extends TestCase
{

    /**
     * 测试更新通知 - 草稿状态可更新全部字段
     */
    public function test_update_draft_notice_success(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '原标题',
            'content' => '原内容',
            'status' => 0,
        ]);

        $action = app(Update::class);
        $dto = new UpdateNoticeDto(
            id: $notice->id,
            title: '更新后标题',
            content: '更新后内容',
            noticeType: 3,
            isTop: 1,
            isPopup: 1,
            expireTime: (now()->addMonth()->timestamp) * 1000
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'title' => '更新后标题',
            'content' => '更新后内容',
            'notice_type' => 3,
            'is_top' => 1,
            'is_popup' => 1,
        ]);
    }

    /**
     * 测试更新通知 - 已发布状态只能更新部分字段
     */
    public function test_update_published_notice_restricted_fields(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'title' => '已发布通知',
            'content' => '已发布内容',
            'is_top' => 0,
            'is_popup' => 0,
            'expire_time' => null,
        ]);

        $action = app(Update::class);
        $dto = new UpdateNoticeDto(
            id: $notice->id,
            title: '尝试修改标题', // 不应该被更新
            isTop: 1, // 应该被更新
            isPopup: 1, // 应该被更新
            expireTime: (now()->addWeek()->timestamp) * 1000 // 应该被更新
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'title' => '已发布通知', // 标题不应该被修改
            'is_top' => 1,
            'is_popup' => 1,
        ]);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertNotNull($updatedNotice->expire_time);
    }

    /**
     * 测试更新通知 - 通知不存在
     */
    public function test_update_notice_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('通知不存在');

        $action = app(Update::class);
        $dto = new UpdateNoticeDto(
            id: 99999,
            title: '不存在的通知'
        );

        $action->handle($dto);
    }

    /**
     * 测试更新通知 - 更新置顶状态
     */
    public function test_update_notice_top_status(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'is_top' => 0,
        ]);

        $action = app(Update::class);
        $dto = new UpdateNoticeDto(
            id: $notice->id,
            isTop: 1
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'is_top' => 1,
        ]);
    }

    /**
     * 测试更新通知 - 更新弹窗状态
     */
    public function test_update_notice_popup_status(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'is_popup' => 0,
        ]);

        $action = app(Update::class);
        $dto = new UpdateNoticeDto(
            id: $notice->id,
            isPopup: 1
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'is_popup' => 1,
        ]);
    }

    /**
     * 测试更新通知 - 更新过期时间
     */
    public function test_update_notice_expire_time(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'expire_time' => null,
        ]);

        $action = app(Update::class);
        $newExpireTime = (now()->addMonth()->timestamp) * 1000;
        $dto = new UpdateNoticeDto(
            id: $notice->id,
            expireTime: $newExpireTime
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        $updatedNotice = NoticeModel::find($notice->id);
        // 验证过期时间被正确设置（转换为 datetime）
        $expectedDatetime = date('Y-m-d H:i:s', $newExpireTime / 1000);
        $this->assertStringContainsString($expectedDatetime, $updatedNotice->expire_time);
    }

    /**
     * 测试更新通知 - 更新成功
     */
    public function test_update_notice_successful(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '原标题',
            'status' => 0,
        ]);

        $action = app(Update::class);

        $dto = new UpdateNoticeDto(
            id: $notice->id,
            title: '更新后标题'
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        // 验证数据已更新
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'title' => '更新后标题',
        ]);
    }

    /**
     * 测试更新通知 - 草稿状态更新所有字段
     */
    public function test_update_draft_notice_all_fields(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '原标题',
            'content' => '原内容',
            'notice_type' => 1,
            'is_top' => 0,
            'is_popup' => 0,
            'status' => 0,
        ]);

        $action = app(Update::class);
        $dto = new UpdateNoticeDto(
            id: $notice->id,
            title: '新标题',
            content: '新内容',
            noticeType: 2,
            isTop: 1,
            isPopup: 1,
            status: 0
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'title' => '新标题',
            'content' => '新内容',
            'notice_type' => 2,
        ]);
    }

    /**
     * 测试更新通知 - 撤回状态可以更新
     */
    public function test_update_withdrawn_notice_success(): void
    {
        $notice = NoticeModel::factory()->withdrawn()->create([
            'title' => '撤回的通知',
            'status' => 2,
        ]);

        $action = app(Update::class);
        $dto = new UpdateNoticeDto(
            id: $notice->id,
            title: '修改撤回的通知',
            content: '新内容'
        );

        $result = $action->handle($dto);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'title' => '修改撤回的通知',
        ]);
    }
}
