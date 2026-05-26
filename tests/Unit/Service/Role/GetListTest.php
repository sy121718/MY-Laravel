<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Role;

use Tests\TestCase;
use App\Service\Role\Create;
use App\Service\Role\GetList;
use App\Service\Role\Dto\CreateRoleDto;
use App\Models\Role\SysRoleModel;

class GetListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 清理所有测试数据
        SysRoleModel::query()->delete();

        $createAction = app(Create::class);

        // 创建测试数据
        $createAction->handle(new CreateRoleDto(
            roleName: '超级管理员',
            roleCode: 'SUPER_ADMIN',
            sortOrder: 1,
            status: 1
        ));

        $createAction->handle(new CreateRoleDto(
            roleName: '普通管理员',
            roleCode: 'ADMIN',
            sortOrder: 2,
            status: 1
        ));

        $createAction->handle(new CreateRoleDto(
            roleName: '访客',
            roleCode: 'GUEST',
            sortOrder: 3,
            status: 0
        ));
    }

    public function test_handle_default_list(): void
    {
        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertIsObject($result);
        $this->assertGreaterThanOrEqual(3, $result->total());
        $this->assertCount(3, $result->items());
    }

    public function test_handle_search_by_role_name(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'search' => '超级',
        ]);

        $this->assertGreaterThan(0, $result->total());
        foreach ($result->items() as $item) {
            $this->assertStringContainsString('超级', $item->role_name);
        }
    }

    public function test_handle_filter_by_status(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'status' => 1,
        ]);

        $this->assertEquals(2, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals(1, $item->status);
        }
    }

    public function test_handle_sort_by_role_name(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'sort_field' => 'role_name',
            'sort_direction' => 'asc',
        ]);

        $names = [];
        foreach ($result->items() as $item) {
            $names[] = $item->role_name;
        }
        $sortedNames = $names;
        sort($sortedNames);
        $this->assertEquals($sortedNames, $names);
    }

    public function test_handle_pagination(): void
    {
        $action = app(GetList::class);

        $page1 = $action->handle(['page' => 1, 'limit' => 2]);
        $page2 = $action->handle(['page' => 2, 'limit' => 2]);

        $this->assertCount(2, $page1->items());
        $this->assertCount(1, $page2->items());
    }

    public function test_handle_with_empty_search(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'search' => '',
        ]);

        // empty string is falsy, should return all results
        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_with_nonexistent_search(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
            'search' => '不存在的角色xyz',
        ]);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }

    public function test_handle_default_sort_order(): void
    {
        $action = app(GetList::class);
        $result = $action->handle([
            'page' => 1,
            'limit' => 10,
        ]);

        // Default sort is sort_order asc, then id asc
        $items = $result->items();
        if (count($items) >= 2) {
            $this->assertLessThanOrEqual($items[1]->sort_order, $items[0]->sort_order);
        }
    }
}
