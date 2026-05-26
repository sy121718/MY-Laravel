<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Ops\LoginLog;

use Tests\TestCase;
use App\Service\Ops\LoginLog\GetList;
use App\Models\Log\SysLoginLogModel;
use App\Models\Admin\SysAdminModel;

class GetListTest extends TestCase
{
    protected int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        SysLoginLogModel::query()->delete();

        // 确保有管理员
        $admin = SysAdminModel::find(1);
        if (!$admin) {
            $admin = SysAdminModel::create([
                'id' => 1,
                'username' => 'admin',
                'name' => 'Administrator',
                'password' => bcrypt('123456'),
                'email' => 'admin@example.com',
                'is_admin' => 1,
                'status' => 1,
                'create_by' => 0,
                'update_by' => 0,
            ]);
        }
        $this->userId = $admin->id;

        // 创建测试数据
        SysLoginLogModel::factory()->count(3)->create([
            'user_id' => $this->userId,
            'status' => 1,
        ]);

        SysLoginLogModel::factory()->count(2)->create([
            'user_id' => $this->userId,
            'status' => 0,
        ]);
    }

    public function test_handle_returns_login_logs(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertIsObject($result);
        $this->assertEquals(5, $result->total());
        $this->assertCount(5, $result->items());
    }

    public function test_handle_pagination(): void
    {
        $action = app(GetList::class);

        $page1 = $action->handle(['page' => 1, 'limit' => 3]);
        $page2 = $action->handle(['page' => 2, 'limit' => 3]);

        $this->assertCount(3, $page1->items());
        $this->assertCount(2, $page2->items());
    }

    public function test_handle_filter_by_status(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'status' => 1,
        ]);

        $this->assertEquals(3, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals(1, $item->status);
        }
    }

    public function test_handle_filter_by_user_id(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'user_id' => $this->userId,
        ]);

        $this->assertEquals(5, $result->total());
    }

    public function test_handle_includes_admin_relation(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        foreach ($result->items() as $item) {
            $this->assertIsObject($item->admin);
        }
    }

    public function test_handle_empty_result(): void
    {
        SysLoginLogModel::query()->delete();

        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }
}
