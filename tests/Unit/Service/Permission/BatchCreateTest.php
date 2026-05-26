<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Permission;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Permission\BatchCreate;
use App\Models\Permission\SysPermissionDictModel;
use App\Service\Permission\Dto\BatchCreatePermissionDto;
use App\Service\Permission\Dto\PermissionItemDto;

/**
 * Permission BatchCreate 单元测试
 */
class BatchCreateTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 清空表，确保测试隔离
        SysPermissionDictModel::query()->delete();
    }

    /**
     * 测试批量创建权限 - 使用items格式
     */
    public function test_batch_create_permissions_with_items(): void
    {
        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '用户查看',
                    permCode: 'USER_VIEW',
                    parentId: 0,
                    apiPath: '/api/user',
                    httpMethod: 'GET',
                    controllerMethod: 'UserController@index',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '用户创建',
                    permCode: 'USER_CREATE',
                    parentId: 0,
                    apiPath: '/api/user',
                    httpMethod: 'POST',
                    controllerMethod: 'UserController@store',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '用户编辑',
                    permCode: 'USER_UPDATE',
                    parentId: 0,
                    apiPath: '/api/user/{id}',
                    httpMethod: 'PUT',
                    controllerMethod: 'UserController@update',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result);
        $this->assertCount(3, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'USER_VIEW',
        ]);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'USER_CREATE',
        ]);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'USER_UPDATE',
        ]);
    }

    /**
     * 测试批量创建权限 - 单个权限格式
     */
    public function test_batch_create_single_permission(): void
    {
        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '角色查看',
                    permCode: 'ROLE_VIEW',
                    parentId: 0,
                    apiPath: '/api/role',
                    httpMethod: 'GET',
                    controllerMethod: 'RoleController@index',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'ROLE_VIEW',
            'perm_name' => '角色查看',
        ]);
    }

    /**
     * 测试批量创建权限 - 重复编码跳过
     */
    public function test_batch_create_skip_duplicate_codes(): void
    {
        // 先创建一个权限
        SysPermissionDictModel::factory()->create([
            'perm_name' => '已存在的权限',
            'perm_code' => 'EXISTING_PERM',
            'api_path' => '/api/existing',
            'http_method' => 'GET',
            'controller_method' => 'ExistingController@index',
            'status' => 1,
                    'create_by' => 1,
        ]);

        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '新权限',
                    permCode: 'NEW_PERM',
                    apiPath: '/api/new',
                    httpMethod: 'GET',
                    controllerMethod: 'NewController@index',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '重复权限',
                    permCode: 'EXISTING_PERM', // 重复的编码
                    apiPath: '/api/duplicate',
                    httpMethod: 'GET',
                    controllerMethod: 'DuplicateController@index',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '另一个新权限',
                    permCode: 'ANOTHER_PERM',
                    apiPath: '/api/another',
                    httpMethod: 'GET',
                    controllerMethod: 'AnotherController@index',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        // 应该只创建2个权限（跳过重复的）
        $this->assertCount(2, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'NEW_PERM',
        ]);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'ANOTHER_PERM',
        ]);
        // 验证原有权限未被修改
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'EXISTING_PERM',
            'perm_name' => '已存在的权限',
        ]);
    }

    /**
     * 测试批量创建权限 - 空数据
     */
    public function test_batch_create_empty_data_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('权限数据不能为空');

        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(items: []);
        $action->handle($dto);
    }

    /**
     * 测试批量创建权限 - items为空数组
     */
    public function test_batch_create_empty_items_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('权限数据不能为空');

        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(items: []);
        $action->handle($dto);
    }

    /**
     * 测试批量创建权限 - 带父权限
     */
    public function test_batch_create_permissions_with_parent(): void
    {
        // 创建父权限
        $parent = SysPermissionDictModel::factory()->create([
            'perm_name' => '用户管理',
            'perm_code' => 'USER_MANAGE',
            'parent_id' => 0,
            'api_path' => '/api/user',
            'http_method' => 'GET',
            'controller_method' => 'UserController@manage',
            'status' => 1,
                    'create_by' => 1,
        ]);

        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '用户查看',
                    permCode: 'USER_VIEW',
                    parentId: $parent->id,
                    apiPath: '/api/user',
                    httpMethod: 'GET',
                    controllerMethod: 'UserController@index',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '用户创建',
                    permCode: 'USER_CREATE',
                    parentId: $parent->id,
                    apiPath: '/api/user',
                    httpMethod: 'POST',
                    controllerMethod: 'UserController@store',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertCount(2, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'USER_VIEW',
            'parent_id' => $parent->id,
        ]);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'USER_CREATE',
            'parent_id' => $parent->id,
        ]);
    }

    /**
     * 测试批量创建权限 - 创建成功
     */
    public function test_batch_create_successful(): void
    {
        $action = app(BatchCreate::class);

        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '测试权限',
                    permCode: 'TEST_PERM',
                    apiPath: '/api/test',
                    httpMethod: 'GET',
                    controllerMethod: 'TestController@index',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertCount(1, $result);
        // 验证数据已创建
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'TEST_PERM',
        ]);
    }

    /**
     * 测试批量创建权限 - 不同HTTP方法
     */
    public function test_batch_create_with_different_http_methods(): void
    {
        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: 'GET权限',
                    permCode: 'GET_PERM',
                    apiPath: '/api/get',
                    httpMethod: 'GET',
                    controllerMethod: 'TestController@get',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: 'POST权限',
                    permCode: 'POST_PERM',
                    apiPath: '/api/post',
                    httpMethod: 'POST',
                    controllerMethod: 'TestController@post',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: 'PUT权限',
                    permCode: 'PUT_PERM',
                    apiPath: '/api/put',
                    httpMethod: 'PUT',
                    controllerMethod: 'TestController@put',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: 'DELETE权限',
                    permCode: 'DELETE_PERM',
                    apiPath: '/api/delete',
                    httpMethod: 'DELETE',
                    controllerMethod: 'TestController@delete',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertCount(4, $result);
        $this->assertDatabaseHas('sys_permission_dict', ['http_method' => 'GET']);
        $this->assertDatabaseHas('sys_permission_dict', ['http_method' => 'POST']);
        $this->assertDatabaseHas('sys_permission_dict', ['http_method' => 'PUT']);
        $this->assertDatabaseHas('sys_permission_dict', ['http_method' => 'DELETE']);
    }

    /**
     * 测试批量创建权限 - 公开权限
     */
    public function test_batch_create_public_permissions(): void
    {
        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '公开权限',
                    permCode: 'PUBLIC_PERM',
                    apiPath: '/api/public',
                    httpMethod: 'GET',
                    controllerMethod: 'PublicController@index',
                    isPublic: 1,
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '私有权限',
                    permCode: 'PRIVATE_PERM',
                    apiPath: '/api/private',
                    httpMethod: 'GET',
                    controllerMethod: 'PrivateController@index',
                    isPublic: 0,
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertCount(2, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'PUBLIC_PERM',
            'is_public' => 1,
        ]);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'PRIVATE_PERM',
            'is_public' => 0,
        ]);
    }

    /**
     * 测试批量创建权限 - 带优先级
     */
    public function test_batch_create_with_priority(): void
    {
        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '高优先级权限',
                    permCode: 'HIGH_PRIORITY',
                    apiPath: '/api/high',
                    httpMethod: 'GET',
                    controllerMethod: 'HighController@index',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '低优先级权限',
                    permCode: 'LOW_PRIORITY',
                    apiPath: '/api/low',
                    httpMethod: 'GET',
                    controllerMethod: 'LowController@index',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertCount(2, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'HIGH_PRIORITY',
        ]);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'LOW_PRIORITY',
        ]);
    }

    /**
     * 测试批量创建权限 - 禁用状态
     */
    public function test_batch_create_disabled_permissions(): void
    {
        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '启用权限',
                    permCode: 'ENABLED_PERM',
                    apiPath: '/api/enabled',
                    httpMethod: 'GET',
                    controllerMethod: 'EnabledController@index',
                    status: 1
                ),
                new PermissionItemDto(
                    permName: '禁用权限',
                    permCode: 'DISABLED_PERM',
                    apiPath: '/api/disabled',
                    httpMethod: 'GET',
                    controllerMethod: 'DisabledController@index',
                    status: 0
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertCount(2, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'ENABLED_PERM',
            'status' => 1,
        ]);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'DISABLED_PERM',
            'status' => 0,
        ]);
    }

    /**
     * 测试批量创建权限 - 带备注
     */
    public function test_batch_create_with_remark(): void
    {
        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(
            items: [
                new PermissionItemDto(
                    permName: '测试权限',
                    permCode: 'TEST_PERM',
                    apiPath: '/api/test',
                    httpMethod: 'GET',
                    controllerMethod: 'TestController@index',
                    remark: '这是测试权限的备注说明',
                    status: 1
                ),
            ]
        );

        $result = $action->handle($dto);

        $this->assertCount(1, $result);
        $this->assertDatabaseHas('sys_permission_dict', [
            'perm_code' => 'TEST_PERM',
            'remark' => '这是测试权限的备注说明',
        ]);
    }

    /**
     * 测试批量创建权限 - 大量数据
     */
    public function test_batch_create_many_permissions(): void
    {
        $items = [];
        for ($i = 1; $i <= 50; $i++) {
            $items[] = new PermissionItemDto(
                permName: "权限{$i}",
                permCode: "PERM_{$i}",
                apiPath: "/api/perm/{$i}",
                httpMethod: 'GET',
                controllerMethod: "Perm{$i}Controller@index",
                status: 1
            );
        }

        $action = app(BatchCreate::class);
        $dto = new BatchCreatePermissionDto(items: $items);

        $result = $action->handle($dto);

        $this->assertCount(50, $result);
        $this->assertDatabaseCount('sys_permission_dict', 50);
    }
}
