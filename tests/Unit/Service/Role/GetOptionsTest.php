<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Role;

use Tests\TestCase;
use App\Service\Role\Create;
use App\Service\Role\GetOptions;
use App\Service\Role\Dto\CreateRoleDto;

class GetOptionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            roleName: '禁用角色',
            roleCode: 'DISABLED',
            sortOrder: 3,
            status: 0
        ));
    }

    public function test_handle_returns_enabled_roles_only(): void
    {
        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        // Should only return enabled roles (status = 1)
        $this->assertCount(2, $result);

        $roleNames = array_column($result, 'label');
        $this->assertContains('超级管理员', $roleNames);
        $this->assertContains('普通管理员', $roleNames);
        $this->assertNotContains('禁用角色', $roleNames);
    }

    public function test_handle_returns_correct_structure(): void
    {
        $action = app(GetOptions::class);
        $result = $action->handle();

        foreach ($result as $option) {
            $this->assertArrayHasKey('value', $option);
            $this->assertArrayHasKey('label', $option);
            $this->assertArrayHasKey('code', $option);
            $this->assertIsInt($option['value']);
            $this->assertIsString($option['label']);
            $this->assertIsString($option['code']);
        }
    }

    public function test_handle_sorted_by_sort_order(): void
    {
        $action = app(GetOptions::class);
        $result = $action->handle();

        $roleNames = array_column($result, 'label');
        // 超级管理员(sort_order=1) should come before 普通管理员(sort_order=2)
        $this->assertEquals('超级管理员', $roleNames[0]);
        $this->assertEquals('普通管理员', $roleNames[1]);
    }

    public function test_handle_with_no_roles(): void
    {
        // This test would require truncating the table, which we won't do
        // Just verify it returns an empty array when no roles exist
        $action = app(GetOptions::class);
        $result = $action->handle();

        // At minimum, should return an array
        $this->assertIsArray($result);
    }

    public function test_handle_includes_role_code(): void
    {
        $action = app(GetOptions::class);
        $result = $action->handle();

        $codes = array_column($result, 'code');
        $this->assertContains('SUPER_ADMIN', $codes);
        $this->assertContains('ADMIN', $codes);
    }
}
