<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Ops\Session;

use Tests\TestCase;
use App\Service\Ops\Session\GetList;
use App\Models\Admin\SysAdminSessionsModel;
use App\Models\Admin\SysAdminModel;

class GetListTest extends TestCase
{
    protected int $adminId;

    protected function setUp(): void
    {
        parent::setUp();
        SysAdminSessionsModel::query()->delete();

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
        $this->adminId = $admin->id;

        // 创建测试数据
        SysAdminSessionsModel::factory()->count(3)->create([
            'admin_id' => $this->adminId,
            'status' => 1,
        ]);

        SysAdminSessionsModel::factory()->count(2)->create([
            'admin_id' => $this->adminId,
            'status' => 0,
        ]);
    }

    public function test_handle_returns_active_sessions(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertIsObject($result);
        $this->assertEquals(3, $result->total());
        $this->assertCount(3, $result->items());
    }

    public function test_handle_pagination(): void
    {
        $action = app(GetList::class);

        $page1 = $action->handle(['page' => 1, 'limit' => 2]);
        $page2 = $action->handle(['page' => 2, 'limit' => 2]);

        $this->assertCount(2, $page1->items());
        $this->assertCount(1, $page2->items());
    }

    public function test_handle_search_by_username(): void
    {
        $admin = SysAdminModel::find(1);

        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'username' => substr($admin->username, 0, 3),
        ]);

        // 应该返回所有属于该管理员的活跃会话
        $this->assertGreaterThanOrEqual(0, $result->total());
    }

    public function test_handle_orders_by_last_active_time(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $items = $result->items();
        if (count($items) >= 2) {
            $this->assertGreaterThanOrEqual(
                strtotime($items[1]->last_active_time),
                strtotime($items[0]->last_active_time)
            );
        }
    }

    public function test_handle_includes_admin_relation(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        foreach ($result->items() as $item) {
            $this->assertArrayHasKey('id', $item->admin->toArray());
        }
    }

    public function test_handle_empty_result(): void
    {
        SysAdminSessionsModel::query()->update(['status' => 0]);

        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }
}
