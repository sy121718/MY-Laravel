<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Ops\Session;

use Tests\TestCase;
use App\Service\Ops\Session\BatchKickout;
use App\Models\Admin\SysAdminSessionsModel;

class BatchKickoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SysAdminSessionsModel::query()->delete();
    }

    public function test_handle_kicks_out_multiple_sessions(): void
    {
        $session1 = SysAdminSessionsModel::factory()->create(['status' => 1]);
        $session2 = SysAdminSessionsModel::factory()->create(['status' => 1]);
        $session3 = SysAdminSessionsModel::factory()->create(['status' => 1]);

        $action = app(BatchKickout::class);
        $result = $action->handle(['ids' => [$session1->id, $session2->id, $session3->id]]);

        $this->assertEquals(3, $result);

        $session1->refresh();
        $session2->refresh();
        $session3->refresh();

        $this->assertEquals(0, $session1->status);
        $this->assertEquals(0, $session2->status);
        $this->assertEquals(0, $session3->status);
    }

    public function test_handle_skips_inactive_sessions(): void
    {
        $session1 = SysAdminSessionsModel::factory()->create(['status' => 1]);
        $session2 = SysAdminSessionsModel::factory()->create(['status' => 0]);

        $action = app(BatchKickout::class);
        $result = $action->handle(['ids' => [$session1->id, $session2->id]]);

        $this->assertEquals(1, $result);

        $session1->refresh();
        $this->assertEquals(0, $session1->status);
    }

    public function test_handle_throws_exception_for_empty_ids(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('会话ID不能为空');

        $action = app(BatchKickout::class);
        $action->handle(['ids' => []]);
    }

    public function test_handle_with_nonexistent_ids(): void
    {
        $session = SysAdminSessionsModel::factory()->create(['status' => 1]);

        $action = app(BatchKickout::class);
        $result = $action->handle(['ids' => [$session->id, 99999, 88888]]);

        $this->assertEquals(1, $result);

        $session->refresh();
        $this->assertEquals(0, $session->status);
    }

    public function test_handle_with_empty_jwt_token(): void
    {
        $session = SysAdminSessionsModel::factory()->create([
            'status' => 1,
            'jwt_token' => '',
        ]);

        $action = app(BatchKickout::class);
        $result = $action->handle(['ids' => [$session->id]]);

        $this->assertEquals(1, $result);

        $session->refresh();
        $this->assertEquals(0, $session->status);
    }
}
