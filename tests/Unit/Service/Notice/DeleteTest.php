<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Notice;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Notice\Delete;
use App\Models\Notice\NoticeModel;
use App\Models\Notice\NoticeTargetModel;
use App\Models\Notice\NoticeReadModel;
use Illuminate\Support\Facades\DB;

/**
 * Notice Delete 单元测试
 */
class DeleteTest extends TestCase
{

    /**
     * 测试删除通知 - 草稿状态可删除
     */
    public function test_delete_draft_notice_success(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '待删除通知',
            'status' => 0,
        ]);

        $action = app(Delete::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('notice', [
            'id' => $notice->id,
        ]);
    }

    /**
     * 测试删除通知 - 撤回状态可删除
     */
    public function test_delete_withdrawn_notice_success(): void
    {
        $notice = NoticeModel::factory()->withdrawn()->create([
            'title' => '撤回的通知',
            'status' => 2,
        ]);

        $action = app(Delete::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('notice', [
            'id' => $notice->id,
        ]);
    }

    /**
     * 测试删除通知 - 已发布状态不能删除
     */
    public function test_delete_published_notice_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('已发布的通知不能删除');

        $notice = NoticeModel::factory()->published()->create([
            'title' => '已发布通知',
            'status' => 1,
        ]);

        $action = app(Delete::class);
        $action->handle($notice->id);
    }

    /**
     * 测试删除通知 - 通知不存在
     */
    public function test_delete_notice_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('通知不存在');

        $action = app(Delete::class);
        $action->handle(99999);
    }

    /**
     * 测试删除通知 - 级联删除目标关联
     */
    public function test_delete_notice_with_targets(): void
    {
        $notice = NoticeModel::factory()->create(['status' => 0]);

        // 创建目标关联
        NoticeTargetModel::factory()->count(3)->create([
            'notice_id' => $notice->id,
        ]);

        $action = app(Delete::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('notice', [
            'id' => $notice->id,
        ]);
        $this->assertDatabaseMissing('notice_target', [
            'notice_id' => $notice->id,
        ]);
    }

    /**
     * 测试删除通知 - 级联删除阅读记录
     */
    public function test_delete_notice_with_read_records(): void
    {
        $notice = NoticeModel::factory()->create(['status' => 0]);

        // 创建阅读记录
        NoticeReadModel::factory()->count(5)->create([
            'notice_id' => $notice->id,
        ]);

        $action = app(Delete::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('notice', [
            'id' => $notice->id,
        ]);
        $this->assertDatabaseMissing('notice_read', [
            'notice_id' => $notice->id,
        ]);
    }

    /**
     * 测试删除通知 - 级联删除所有关联数据
     */
    public function test_delete_notice_with_all_relations(): void
    {
        $notice = NoticeModel::factory()->create(['status' => 0]);

        // 创建目标关联
        NoticeTargetModel::factory()->count(3)->create([
            'notice_id' => $notice->id,
        ]);

        // 创建阅读记录
        NoticeReadModel::factory()->count(5)->create([
            'notice_id' => $notice->id,
        ]);

        $action = app(Delete::class);
        $result = $action->handle($notice->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('notice', [
            'id' => $notice->id,
        ]);
        $this->assertDatabaseMissing('notice_target', [
            'notice_id' => $notice->id,
        ]);
        $this->assertDatabaseMissing('notice_read', [
            'notice_id' => $notice->id,
        ]);
    }

    /**
     * 测试删除通知 - 事务回滚
     */
    public function test_delete_notice_in_transaction(): void
    {
        $notice = NoticeModel::factory()->create([
            'title' => '事务删除测试',
            'status' => 0,
        ]);

        // Delete action 内部使用 DB::transaction 包装
        $action = app(Delete::class);

        $result = $action->handle($notice->id);

        $this->assertTrue($result);

        // 验证数据已被删除（内部事务独立提交）
        $this->assertDatabaseMissing('notice', [
            'id' => $notice->id,
        ]);
    }

    /**
     * 测试删除通知 - 多条通知同时删除
     */
    public function test_delete_multiple_notices(): void
    {
        $notice1 = NoticeModel::factory()->create(['status' => 0]);
        $notice2 = NoticeModel::factory()->create(['status' => 0]);

        $action = app(Delete::class);

        $result1 = $action->handle($notice1->id);
        $result2 = $action->handle($notice2->id);

        $this->assertTrue($result1);
        $this->assertTrue($result2);

        $this->assertDatabaseMissing('notice', [
            'id' => $notice1->id,
        ]);
        $this->assertDatabaseMissing('notice', [
            'id' => $notice2->id,
        ]);
    }

    /**
     * 测试删除通知 - 不同类型的通知
     */
    public function test_delete_different_notice_types(): void
    {
        $types = [1, 2, 3];
        $action = app(Delete::class);

        foreach ($types as $type) {
            $notice = NoticeModel::factory()->create([
                'notice_type' => $type,
                'status' => 0,
            ]);

            $result = $action->handle($notice->id);
            $this->assertTrue($result);

            $this->assertDatabaseMissing('notice', [
                'id' => $notice->id,
            ]);
        }
    }
}
