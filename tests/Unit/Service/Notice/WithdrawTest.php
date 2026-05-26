<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Notice;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Notice\Withdraw;
use App\Models\Notice\NoticeModel;

/**
 * Notice Withdraw 单元测试
 */
class WithdrawTest extends TestCase
{

    /**
     * 测试撤回通知 - 成功场景
     */
    public function test_withdraw_notice_success(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'title' => '已发布通知',
            'content' => '通知内容',
            'status' => 1,
        ]);

        $action = app(Withdraw::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'status' => 2,
        ]);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(2, $updatedNotice->status);
    }

    /**
     * 测试撤回通知 - 通知不存在
     */
    public function test_withdraw_notice_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('通知不存在');

        $action = app(Withdraw::class);
        $action->handle(99999);
    }

    /**
     * 测试撤回通知 - 草稿状态不能撤回
     */
    public function test_withdraw_draft_notice_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('只能撤回已发布的通知');

        $notice = NoticeModel::factory()->create([
            'title' => '草稿通知',
            'status' => 0,
        ]);

        $action = app(Withdraw::class);
        $action->handle($notice->id);
    }

    /**
     * 测试撤回通知 - 已撤回状态不能再次撤回
     */
    public function test_withdraw_already_withdrawn_notice_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('只能撤回已发布的通知');

        $notice = NoticeModel::factory()->withdrawn()->create([
            'title' => '已撤回通知',
            'status' => 2,
        ]);

        $action = app(Withdraw::class);
        $action->handle($notice->id);
    }

    /**
     * 测试撤回通知 - 已发布状态可以撤回
     */
    public function test_withdraw_published_notice(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'title' => '待撤回通知',
            'content' => '内容',
            'status' => 1,
        ]);

        $action = app(Withdraw::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(2, $updatedNotice->status);
    }

    /**
     * 测试撤回通知 - 撤回成功并持久化
     */
    public function test_withdraw_notice_persists_to_database(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'title' => '持久化测试通知',
            'status' => 1,
        ]);

        $action = app(Withdraw::class);

        $result = $action->handle($notice->id);

        $this->assertTrue($result);

        // 验证状态已持久化到数据库
        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(2, $updatedNotice->status);
        $this->assertDatabaseHas('notice', [
            'id' => $notice->id,
            'status' => 2,
        ]);
    }

    /**
     * 测试撤回通知 - 不同类型的通知
     */
    public function test_withdraw_different_notice_types(): void
    {
        $types = [1, 2, 3];
        $action = app(Withdraw::class);

        foreach ($types as $type) {
            $notice = NoticeModel::factory()->published()->create([
                'notice_type' => $type,
                'status' => 1,
            ]);

            $result = $action->handle($notice->id);
            $this->assertTrue($result);

            $updatedNotice = NoticeModel::find($notice->id);
            $this->assertEquals(2, $updatedNotice->status);
        }
    }

    /**
     * 测试撤回通知 - 批量撤回
     */
    public function test_withdraw_multiple_notices(): void
    {
        $notice1 = NoticeModel::factory()->published()->create(['status' => 1]);
        $notice2 = NoticeModel::factory()->published()->create(['status' => 1]);
        $notice3 = NoticeModel::factory()->published()->create(['status' => 1]);

        $action = app(Withdraw::class);

        $result1 = $action->handle($notice1->id);
        $result2 = $action->handle($notice2->id);
        $result3 = $action->handle($notice3->id);

        $this->assertTrue($result1);
        $this->assertTrue($result2);
        $this->assertTrue($result3);

        $this->assertDatabaseHas('notice', [
            'id' => $notice1->id,
            'status' => 2,
        ]);
        $this->assertDatabaseHas('notice', [
            'id' => $notice2->id,
            'status' => 2,
        ]);
        $this->assertDatabaseHas('notice', [
            'id' => $notice3->id,
            'status' => 2,
        ]);
    }

    /**
     * 测试撤回通知 - 撤回后可重新发布
     */
    public function test_withdraw_then_republish_notice(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'title' => '可重新发布的通知',
            'status' => 1,
        ]);

        // 先撤回
        $withdrawAction = app(Withdraw::class);
        $withdrawResult = $withdrawAction->handle($notice->id);
        $this->assertTrue($withdrawResult);

        // 验证已撤回
        $withdrawnNotice = NoticeModel::find($notice->id);
        $this->assertEquals(2, $withdrawnNotice->status);

        // 重新发布
        $publishAction = \App\Service\Notice\Publish::class;
        $publishActionInstance = app($publishAction);
        $publishResult = $publishActionInstance->handle(['id' => $notice->id]);
        $this->assertTrue($publishResult);

        // 验证已重新发布
        $republishedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(1, $republishedNotice->status);
    }

    /**
     * 测试撤回通知 - 带阅读记录的通知
     */
    public function test_withdraw_notice_with_read_records(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'title' => '有阅读记录的通知',
            'status' => 1,
            'read_count' => 10,
        ]);

        // 创建阅读记录
        \App\Models\Notice\NoticeReadModel::factory()->count(5)->create([
            'notice_id' => $notice->id,
        ]);

        $action = app(Withdraw::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(2, $updatedNotice->status);

        // 验证阅读记录仍然存在
        $this->assertDatabaseHas('notice_read', [
            'notice_id' => $notice->id,
        ]);
    }

    /**
     * 测试撤回通知 - 带目标关联的通知
     */
    public function test_withdraw_notice_with_targets(): void
    {
        $notice = NoticeModel::factory()->published()->create([
            'title' => '有目标关联的通知',
            'status' => 1,
        ]);

        // 创建目标关联
        \App\Models\Notice\NoticeTargetModel::factory()->count(3)->create([
            'notice_id' => $notice->id,
        ]);

        $action = app(Withdraw::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);

        $updatedNotice = NoticeModel::find($notice->id);
        $this->assertEquals(2, $updatedNotice->status);

        // 验证目标关联仍然存在
        $this->assertDatabaseHas('notice_target', [
            'notice_id' => $notice->id,
        ]);
    }
}
