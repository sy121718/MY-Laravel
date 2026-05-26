<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Ops\Session;

use Tests\TestCase;
use App\Service\Ops\Session\Kickout;
use App\Models\Admin\SysAdminSessionsModel;

class KickoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SysAdminSessionsModel::query()->delete();
    }

    public function test_handle_kicks_out_single_session(): void
    {
        $session = SysAdminSessionsModel::factory()->create([
            'status' => 1,
        ]);

        $action = app(Kickout::class);
        $result = $action->handle($session->id);

        $this->assertEquals(1, $result);

        $session->refresh();
        $this->assertEquals(0, $session->status);
    }

    public function test_handle_returns_zero_for_already_kicked_session(): void
    {
        $session = SysAdminSessionsModel::factory()->create([
            'status' => 0,
        ]);

        $action = app(Kickout::class);
        $result = $action->handle($session->id);

        $this->assertEquals(0, $result);
    }

    public function test_handle_returns_zero_for_nonexistent_id(): void
    {
        $action = app(Kickout::class);
        $result = $action->handle(999999);

        // 不存在的会话ID，BatchKickout 会找不到记录，返回 0
        $this->assertEquals(0, $result);
    }

    public function test_handle_with_multiple_kickouts(): void
    {
        $session1 = SysAdminSessionsModel::factory()->create(['status' => 1]);
        $session2 = SysAdminSessionsModel::factory()->create(['status' => 1]);

        $action = app(Kickout::class);
        $result1 = $action->handle($session1->id);
        $result2 = $action->handle($session2->id);

        $this->assertEquals(1, $result1);
        $this->assertEquals(1, $result2);

        $session1->refresh();
        $session2->refresh();

        $this->assertEquals(0, $session1->status);
        $this->assertEquals(0, $session2->status);
    }
}
