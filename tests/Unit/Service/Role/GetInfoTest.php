<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Role;

use Tests\TestCase;
use App\Service\Role\Create;
use App\Service\Role\GetInfo;
use App\Service\Role\Dto\CreateRoleDto;
use App\Models\Role\SysRoleModel;

class GetInfoTest extends TestCase
{
    private int $testRoleId;

    protected function setUp(): void
    {
        parent::setUp();

        $createAction = app(Create::class);
        $dto = new CreateRoleDto(
            roleName: '测试角色',
            roleCode: 'TEST_ROLE',
            status: 1
        );
        $result = $createAction->handle($dto);
        $this->testRoleId = $result['id'];
    }

    public function test_handle_success(): void
    {
        $action = app(GetInfo::class);
        $result = $action->handle($this->testRoleId);

        $this->assertIsArray($result);
        $this->assertEquals($this->testRoleId, $result['id']);
        $this->assertEquals('测试角色', $result['role_name']);
        $this->assertEquals('TEST_ROLE', $result['role_code']);
        $this->assertArrayHasKey('creator', $result);
        $this->assertArrayHasKey('menus', $result);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色不存在');

        $action = app(GetInfo::class);
        $action->handle(999999);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色不存在');

        $action = app(GetInfo::class);
        $action->handle(0);
    }

    public function test_handle_includes_creator(): void
    {
        $action = app(GetInfo::class);
        $result = $action->handle($this->testRoleId);

        // creator may be null if user doesn't exist
        $this->assertArrayHasKey('creator', $result);
        if ($result['creator'] !== null) {
            $this->assertIsArray($result['creator']);
            $this->assertArrayHasKey('id', $result['creator']);
        }
    }

    public function test_handle_includes_menus(): void
    {
        $action = app(GetInfo::class);
        $result = $action->handle($this->testRoleId);

        $this->assertIsArray($result['menus']);
        // menus should be an empty array initially
        $this->assertIsArray($result['menus']);
    }
}
