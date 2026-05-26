<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Notice;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Notice\Publish;
use App\Models\Notice\NoticeModel;

/**
 * Notice Publish 单元测试
 */
class PublishTest extends TestCase
{

    /**
     * 测试发布通知 - 成功场景
     */
    public function test_publish_notice_success(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '待发布通知',
            'content' => '通知内容',
            'status' => 0,
        ]);

        $action = app(Publish::class);
        $result = $action->handle(['id' => $notice->id]);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'status' => 1,
        ]);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertNotNull($updatedNotice->publish_time);
    }

    /**
     * 测试发布通知 - 自定义发布时间
     */
    public function test_publish_notice_with_custom_time(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '定时发布通知',
            'status' => 0,
        ]);

        $customTime = (now()->addHour()->timestamp) * 1000;
        $action = app(Publish::class);
        $result = $action->handle([
            'id' => $notice->id,
            'publish_time' => $customTime,
        ]);

        $this->assertTrue($result);

        $updatedNotice = NoticeModel::find($notice->id);
        // 验证发布时间被正确设置（转换为 datetime）
        $expectedDatetime = date('Y-m-d H:i:s', $customTime / 1000);
        $this->assertStringContainsString($expectedDatetime, $updatedNotice->publish_time);
    }

    /**
     * 测试发布通知 - 通知不存在
     */
    public function test_publish_notice_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('通知不存在');

        $action = app(Publish::class);
        $action->handle(['id' => 99999]);
    }

    /**
     * 测试发布通知 - 已发布状态不能再次发布
     */
    public function test_publish_already_published_notice_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('通知已发布');

        $notice = NoticeModel::factory()->published()->create([
            'title' => '已发布通知',
            'status' => 1,
        ]);

        $action = app(Publish::class);
        $action->handle(['id' => $notice->id]);
    }

    /**
     * 测试发布通知 - 草稿状态可以发布
     */
    public function test_publish_draft_notice(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '草稿通知',
            'content' => '草稿内容',
            'status' => 0,
        ]);

        $action = app(Publish::class);
        $result = $action->handle(['id' => $notice->id]);

        $this->assertTrue($result);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(1, $updatedNotice->status);
        $this->assertNotNull($updatedNotice->publish_time);
    }

    /**
     * 测试发布通知 - 撤回状态可以重新发布
     */
    public function test_republish_withdrawn_notice(): void
    {
        $notice = NoticeModel::factory()->withdrawn()->create([
            'title' => '撤回的通知',
            'status' => 2,
        ]);

        $action = app(Publish::class);
        $result = $action->handle(['id' => $notice->id]);

        $this->assertTrue($result);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(1, $updatedNotice->status);
    }

    /**
     * 测试发布通知 - 发布成功并持久化
     */
    public function test_publish_notice_persists_to_database(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '持久化测试通知',
            'status' => 0,
        ]);

        $action = app(Publish::class);

        $result = $action->handle(['id' => $notice->id]);

        $this->assertTrue($result);

        // 验证状态已持久化到数据库
        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(1, $updatedNotice->status);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'status' => 1,
        ]);
    }

    /**
     * 测试发布通知 - 不同类型的通知
     */
    public function test_publish_different_notice_types(): void
    {
        $types = [1, 2, 3];
        $action = app(Publish::class);

        foreach ($types as $type) {
            $notice = NoticeModel::factory()->create([
                'notice_type' => $type,
                'status' => 0,
            ]);

            $result = $action->handle(['id' => $notice->id]);
            $this->assertTrue($result);

            $updatedNotice = NoticeModel::find($notice->id);
            $this->assertEquals(1, $updatedNotice->status);
        }
    }

    /**
     * 测试发布通知 - 发布时间自动设置
     */
    public function test_publish_notice_auto_set_time(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '自动设置发布时间',
            'status' => 0,
        ]);

        $beforePublish = now();

        $action = app(Publish::class);
        $result = $action->handle(['id' => $notice->id]);

        $afterPublish = now();

        $this->assertTrue($result);

        $updatedNotice = NoticeModel::find($notice->id);
        // 验证发布时间被自动设置（转换为 datetime 格式）
        $this->assertNotNull($updatedNotice->publish_time);
        // 验证发布时间在合理范围内
        $publishTime = \Carbon\Carbon::parse($updatedNotice->publish_time);
        $this->assertGreaterThanOrEqual($beforePublish->timestamp, $publishTime->timestamp);
        $this->assertLessThanOrEqual($afterPublish->timestamp, $publishTime->timestamp);
    }

    /**
     * 测试发布通知 - 批量发布
     */
    public function test_publish_multiple_notices(): void
    {
        $notice1 = NoticeModel::factory()->create(['status' => 0]);
        $notice2 = NoticeModel::factory()->create(['status' => 0]);
        $notice3 = NoticeModel::factory()->create(['status' => 0]);

        $action = app(Publish::class);

        $result1 = $action->handle(['id' => $notice1->id]);
        $result2 = $action->handle(['id' => $notice2->id]);
        $result3 = $action->handle(['id' => $notice3->id]);

        $this->assertTrue($result1);
        $this->assertTrue($result2);
        $this->assertTrue($result3);

        $this->assertDatabaseHas('notice', [
            'id' => $notice1->id,
            'status' => 1,
        ]);
        $this->assertDatabaseHas('notice', [
            'id' => $notice2->id,
            'status' => 1,
        ]);
        $this->assertDatabaseHas('notice', [
            'id' => $notice3->id,
            'status' => 1,
        ]);
    }
}
