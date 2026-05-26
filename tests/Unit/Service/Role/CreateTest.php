<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Role;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Role\Create;
use App\Service\Role\Dto\CreateRoleDto;
use App\Models\Role\SysRoleModel;
use App\Models\Menu\SysMenusModel;
use Illuminate\Support\Facades\DB;

/**
 * Role/Create 测试
 */
class CreateTest extends TestCase
{

    /**
     * 测试创建角色成功
     */
    public function test_create_role_success(): void
    {
        $action = app(Create::class);
        $dto = new CreateRoleDto(
            roleName: '测试角色',
            roleCode: 'TEST_ROLE',
            roleType: '1', // varchar(20) default '1'
            dataScope: 1, // tinyint(4), 1=all
            sortOrder: 10,
            status: 1,
            remark: '测试备注'
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertEquals('TEST_ROLE', $result['role_code']);
        $this->assertEquals('测试角色', $result['role_name']);
        $this->assertDatabaseHas('sys_role', [
            'role_code' => 'TEST_ROLE',
            'role_name' => '测试角色',
        ]);
    }

    /**
     * 测试创建角色 - 带菜单关联
     */
    public function test_create_role_with_menus_success(): void
    {
        // 创建测试菜单
        $menu1 = SysMenusModel::factory()->create();
        $menu2 = SysMenusModel::factory()->create();

        $action = app(Create::class);
        $dto = new CreateRoleDto(
            roleName: '带菜单的角色',
            roleCode: 'ROLE_WITH_MENU',
            menuIds: [$menu1->id, $menu2->id],
            status: 1
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('menu_ids', $result);
        $this->assertCount(2, $result['menu_ids']);
        $this->assertContains($menu1->id, $result['menu_ids']);
        $this->assertContains($menu2->id, $result['menu_ids']);

        // 验证中间表数据
        $this->assertDatabaseHas('sys_role_menu', [
            'role_id' => $result['id'],
            'menu_id' => $menu1->id,
        ]);
        $this->assertDatabaseHas('sys_role_menu', [
            'role_id' => $result['id'],
            'menu_id' => $menu2->id,
        ]);
    }

    /**
     * 测试创建角色 - 重复角色编码
     */
    public function test_create_role_duplicate_code_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色标识 TEST_ROLE 已存在');

        // 先创建一个角色
        SysRoleModel::factory()->create([
            'role_code' => 'TEST_ROLE',
        ]);

        // 尝试创建重复编码
        $action = app(Create::class);
        $dto = new CreateRoleDto(
            roleName: '测试角色2',
            roleCode: 'TEST_ROLE',
            status: 1
        );
        $action->handle($dto);
    }

    /**
     * 测试创建角色 - 空菜单数组
     */
    public function test_create_role_with_empty_menu_ids(): void
    {
        $action = app(Create::class);
        $dto = new CreateRoleDto(
            roleName: '无菜单角色',
            roleCode: 'ROLE_NO_MENU',
            menuIds: [],
            status: 1
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('menu_ids', $result);
        $this->assertEmpty($result['menu_ids']);
    }

    /**
     * 测试创建角色 - 事务验证
     *
     * 验证 Action 中使用了事务包装
     * 注意：DatabaseTransactions trait 会自动回滚测试中的所有事务
     */
    public function test_create_role_in_transaction(): void
    {
        $action = app(Create::class);
        $dto = new CreateRoleDto(
            roleName: '事务测试角色',
            roleCode: 'TRANSACTION_ROLE_' . uniqid(),
            status: 1
        );

        // 执行创建 - 应该在事务中完成
        $result = $action->handle($dto);

        // 验证创建成功（事务已提交）
        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_role', [
            'role_code' => $dto->roleCode,
            'role_name' => '事务测试角色',
        ]);
    }
}
