<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Admin\Manage;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Admin\Manage\GetList;
use App\Models\Admin\SysAdminModel;

/**
 * 获取管理员列表单元测试
 */
class GetListTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 清空表，确保测试隔离
        SysAdminModel::query()->delete();
    }

    /**
     * 测试获取管理员列表成功
     */
    public function test_get_admin_list_success(): void
    {
        SysAdminModel::factory()->count(15)->create();

        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
        ]);

        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(1, $result->currentPage());
        $this->assertTrue($result->total() >= 15);
    }

    /**
     * 测试获取管理员列表 - 默认分页
     */
    public function test_get_admin_list_with_default_pagination(): void
    {
        SysAdminModel::factory()->count(5)->create();

        $action = app(GetList::class);
        $result = $action->handle([]);

        $this->assertEquals(10, $result->perPage()); // 默认每页10条
        $this->assertEquals(1, $result->currentPage()); // 默认第1页
    }

    /**
     * 测试获取管理员列表 - 自定义每页数量
     */
    public function test_get_admin_list_with_custom_limit(): void
    {
        SysAdminModel::factory()->count(25)->create();

        $action = app(GetList::class);
        $result = $action->handle([
            'limit' => 5,
        ]);

        $this->assertEquals(5, $result->perPage());
        $this->assertTrue($result->total() >= 25);
    }

    /**
     * 测试获取管理员列表 - 自定义页码
     */
    public function test_get_admin_list_with_custom_page(): void
    {
        SysAdminModel::factory()->count(25)->create();

        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 2,
            'limit' => 10,
        ]);

        $this->assertEquals(2, $result->currentPage());
        $this->assertEquals(10, $result->perPage());
    }

    /**
     * 测试获取管理员列表 - 搜索用户名
     */
    public function test_get_admin_list_search_by_username(): void
    {
        SysAdminModel::factory()->create([
            'username' => 'searchable_admin',
            'name' => '其他',
            'email' => 'other@example.com',
        ]);

        SysAdminModel::factory()->create([
            'username' => 'other_admin',
            'name' => '其他',
            'email' => 'other2@example.com',
        ]);

        $action = app(GetList::class);
        $result = $action->handle([
            'search' => 'searchable',
        ]);

        $this->assertTrue($result->total() >= 1);
        foreach ($result->items() as $admin) {
            $this->assertStringContainsString('searchable', $admin->username);
        }
    }

    /**
     * 测试获取管理员列表 - 搜索昵称
     */
    public function test_get_admin_list_search_by_name(): void
    {
        SysAdminModel::factory()->create([
            'username' => 'admin1',
            'name' => '测试管理员',
        ]);

        SysAdminModel::factory()->create([
            'username' => 'admin2',
            'name' => '普通用户',
        ]);

        $action = app(GetList::class);
        $result = $action->handle([
            'search' => '测试',
        ]);

        $this->assertTrue($result->total() >= 1);
    }

    /**
     * 测试获取管理员列表 - 搜索邮箱
     */
    public function test_get_admin_list_search_by_email(): void
    {
        SysAdminModel::factory()->create([
            'username' => 'admin1',
            'email' => 'test@example.com',
        ]);

        SysAdminModel::factory()->create([
            'username' => 'admin2',
            'email' => 'other@example.com',
        ]);

        $action = app(GetList::class);
        $result = $action->handle([
            'search' => 'test@example',
        ]);

        $this->assertTrue($result->total() >= 1);
    }

    /**
     * 测试获取管理员列表 - 搜索无结果
     */
    public function test_get_admin_list_search_no_results(): void
    {
        SysAdminModel::factory()->count(5)->create([
            'username' => 'admin',
        ]);

        $action = app(GetList::class);
        $result = $action->handle([
            'search' => 'nonexistent',
        ]);

        $this->assertEquals(0, $result->total());
    }

    /**
     * 测试获取管理员列表 - 按状态筛选(启用)
     */
    public function test_get_admin_list_filter_by_active_status(): void
    {
        SysAdminModel::factory()->count(3)->create(['status' => 1]);
        SysAdminModel::factory()->count(2)->create(['status' => 0]);

        $action = app(GetList::class);
        $result = $action->handle([
            'status' => 1,
        ]);

        $this->assertTrue($result->total() >= 3);
        foreach ($result->items() as $admin) {
            $this->assertEquals(1, $admin->status);
        }
    }

    /**
     * 测试获取管理员列表 - 按状态筛选(禁用)
     */
    public function test_get_admin_list_filter_by_inactive_status(): void
    {
        SysAdminModel::factory()->count(3)->create(['status' => 1]);
        SysAdminModel::factory()->count(2)->create(['status' => 0]);

        $action = app(GetList::class);
        $result = $action->handle([
            'status' => 0,
        ]);

        $this->assertTrue($result->total() >= 2);
        foreach ($result->items() as $admin) {
            $this->assertEquals(0, $admin->status);
        }
    }

    /**
     * 测试获取管理员列表 - 默认排序
     */
    public function test_get_admin_list_default_sorting(): void
    {
        SysAdminModel::factory()->create(['id' => 1]);
        SysAdminModel::factory()->create(['id' => 2]);
        SysAdminModel::factory()->create(['id' => 3]);

        $action = app(GetList::class);
        $result = $action->handle([]);

        $items = $result->items();
        if (count($items) >= 2) {
            $this->assertGreaterThan($items[1]->id, $items[0]->id);
        }
    }

    /**
     * 测试获取管理员列表 - 自定义排序字段
     */
    public function test_get_admin_list_with_custom_sort_field(): void
    {
        SysAdminModel::factory()->create([
            'username' => 'admin_a',
        ]);

        SysAdminModel::factory()->create([
            'username' => 'admin_b',
        ]);

        $action = app(GetList::class);
        $result = $action->handle([
            'sort_field' => 'username',
            'sort_direction' => 'asc',
        ]);

        $items = $result->items();
        if (count($items) >= 2) {
            $this->assertLessThan($items[1]->username, $items[0]->username);
        }
    }

    /**
     * 测试获取管理员列表 - 升序排序
     */
    public function test_get_admin_list_with_asc_sorting(): void
    {
        SysAdminModel::factory()->create(['id' => 1]);
        SysAdminModel::factory()->create(['id' => 2]);

        $action = app(GetList::class);
        $result = $action->handle([
            'sort_field' => 'id',
            'sort_direction' => 'asc',
        ]);

        $items = $result->items();
        if (count($items) >= 2) {
            $this->assertLessThan($items[1]->id, $items[0]->id);
        }
    }

    /**
     * 测试获取管理员列表 - 降序排序
     */
    public function test_get_admin_list_with_desc_sorting(): void
    {
        SysAdminModel::factory()->create(['id' => 1]);
        SysAdminModel::factory()->create(['id' => 2]);

        $action = app(GetList::class);
        $result = $action->handle([
            'sort_field' => 'id',
            'sort_direction' => 'desc',
        ]);

        $items = $result->items();
        if (count($items) >= 2) {
            $this->assertGreaterThan($items[1]->id, $items[0]->id);
        }
    }

    /**
     * 测试获取管理员列表 - 搜索+状态+排序组合
     */
    public function test_get_admin_list_with_combined_filters(): void
    {
        SysAdminModel::factory()->create([
            'username' => 'test_admin_1',
            'status' => 1,
        ]);

        SysAdminModel::factory()->create([
            'username' => 'test_admin_2',
            'status' => 0,
        ]);

        SysAdminModel::factory()->create([
            'username' => 'other_admin',
            'status' => 1,
        ]);

        $action = app(GetList::class);
        $result = $action->handle([
            'search' => 'test',
            'status' => 1,
            'sort_field' => 'id',
            'sort_direction' => 'desc',
        ]);

        $this->assertTrue($result->total() >= 1);
        foreach ($result->items() as $admin) {
            $this->assertStringContainsString('test', $admin->username);
            $this->assertEquals(1, $admin->status);
        }
    }

    /**
     * 测试获取管理员列表 - 空列表
     */
    public function test_get_admin_list_empty(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([]);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }

    /**
     * 测试获取管理员列表 - 超出页码范围
     * Laravel paginate 当页码超出范围时，返回空结果但 total 正确
     */
    public function test_get_admin_list_page_out_of_range(): void
    {
        SysAdminModel::factory()->count(5)->create();

        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 999,
            'limit' => 10,
        ]);

        // 超出页码范围时，total 仍然正确，但 items 为空
        $this->assertEquals(5, $result->total());
        $this->assertCount(0, $result->items());
    }

    /**
     * 测试获取管理员列表 - 返回正确的数据结构
     */
    public function test_get_admin_list_returns_correct_structure(): void
    {
        SysAdminModel::factory()->create();

        $action = app(GetList::class);
        $result = $action->handle([]);

        $this->assertIsObject($result);
        $this->assertTrue(method_exists($result, 'items'));
        $this->assertTrue(method_exists($result, 'total'));
        $this->assertTrue(method_exists($result, 'perPage'));
        $this->assertTrue(method_exists($result, 'currentPage'));
    }
}
