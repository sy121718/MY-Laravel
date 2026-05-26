<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Ops\OperationLog;

use Tests\TestCase;
use App\Service\Ops\OperationLog\GetList;
use App\Models\Log\SysOperationLogsModel;
use App\Models\Admin\SysAdminModel;
use App\Models\Menu\SysMenusModel;

class GetListTest extends TestCase
{
    protected int $adminId;
    protected int $menuId;

    protected function setUp(): void
    {
        parent::setUp();
        SysOperationLogsModel::query()->delete();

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

        // 创建菜单
        $menu = SysMenusModel::create([
            'menu_name' => '测试菜单',
            'menu_code' => 'test_menu',
            'parent_id' => 0,
            'status' => 1,
            'create_by' => 1,
        ]);
        $this->menuId = $menu->id;

        // 创建测试数据
        SysOperationLogsModel::factory()->count(3)->create([
            'admin_id' => $this->adminId,
            'menu_id' => $this->menuId,
            'result' => 1,
        ]);

        SysOperationLogsModel::factory()->count(2)->create([
            'admin_id' => $this->adminId,
            'menu_id' => $this->menuId,
            'result' => 0,
        ]);
    }

    public function test_handle_returns_operation_logs(): void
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

    public function test_handle_filter_by_admin_id(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'admin_id' => $this->adminId,
        ]);

        $this->assertEquals(5, $result->total());
    }

    public function test_handle_filter_by_menu_id(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'menu_id' => $this->menuId,
        ]);

        $this->assertEquals(5, $result->total());
    }

    public function test_handle_filter_by_result(): void
    {
        $action = app(GetList::class);

        // 首先检查数据库中的实际数据
        $actualSuccessCount = SysOperationLogsModel::where('result', 1)->count();
        $actualErrorCount = SysOperationLogsModel::where('result', 0)->count();

        // 测试成功的操作
        $resultSuccess = $action->handle([
            'page' => 1,
            'limit' => 10,
            'result' => 'success',
        ]);

        $this->assertEquals($actualSuccessCount, $resultSuccess->total());
        foreach ($resultSuccess->items() as $item) {
            $this->assertEquals(1, $item->result);
        }

        // 测试失败的操作
        $resultError = $action->handle([
            'page' => 1,
            'limit' => 10,
            'result' => 'error',
        ]);

        $this->assertEquals($actualErrorCount, $resultError->total());
        foreach ($resultError->items() as $item) {
            $this->assertEquals(0, $item->result);
        }
    }

    public function test_handle_includes_relations(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        foreach ($result->items() as $item) {
            $this->assertIsObject($item->admin);
            $this->assertIsObject($item->menu);
        }
    }

    public function test_handle_empty_result(): void
    {
        SysOperationLogsModel::query()->delete();

        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }
}
