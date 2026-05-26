<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\Permission;

use App\Service\Permission\Dto\PermissionItemDto;
use App\Service\Permission\Dto\BatchCreatePermissionDto;
use App\Service\Permission\Dto\BatchUpdatePermissionDto;
use Tests\TestCase;

/**
 * Permission DTO 测试
 */
class PermissionDtoTest extends TestCase
{
    public function test_permission_item_dto_from_array(): void
    {
        $data = [
            'perm_code' => 'user:add',
            'perm_name' => '用户添加',
            'parent_id' => 0,
            'api_path' => '/api/user/add',
            'http_method' => 'POST',
            'controller_method' => 'UserController@add',
            'is_public' => 0,
            'status' => 1,
            'remark' => '添加用户权限',
        ];

        $dto = PermissionItemDto::fromArray($data);

        $this->assertEquals('user:add', $dto->permCode);
        $this->assertEquals('用户添加', $dto->permName);
        $this->assertEquals(0, $dto->parentId);
        $this->assertEquals('/api/user/add', $dto->apiPath);
        $this->assertEquals('POST', $dto->httpMethod);
        $this->assertEquals('UserController@add', $dto->controllerMethod);
        $this->assertEquals(0, $dto->isPublic);
        $this->assertEquals(1, $dto->status);
        $this->assertEquals('添加用户权限', $dto->remark);
    }

    public function test_permission_item_dto_with_defaults(): void
    {
        $data = [
            'perm_code' => 'test:view',
            'perm_name' => 'Test View',
        ];

        $dto = PermissionItemDto::fromArray($data);

        $this->assertEquals('test:view', $dto->permCode);
        $this->assertEquals('Test View', $dto->permName);
        $this->assertEquals(0, $dto->isPublic); // 默认值
        $this->assertEquals(1, $dto->status); // 默认值
    }

    public function test_batch_create_permission_dto_from_array(): void
    {
        $data = [
            'items' => [
                [
                    'perm_code' => 'user:add',
                    'perm_name' => '用户添加',
                    'api_path' => '/api/user/add',
                    'http_method' => 'POST',
                ],
                [
                    'perm_code' => 'user:edit',
                    'perm_name' => '用户编辑',
                    'api_path' => '/api/user/edit',
                    'http_method' => 'PUT',
                ],
            ],
        ];

        $dto = BatchCreatePermissionDto::fromArray($data);

        $this->assertIsArray($dto->items);
        $this->assertCount(2, $dto->items);
        $this->assertInstanceOf(PermissionItemDto::class, $dto->items[0]);
        $this->assertEquals('user:add', $dto->items[0]->permCode);
        $this->assertEquals('用户添加', $dto->items[0]->permName);
        $this->assertEquals('user:edit', $dto->items[1]->permCode);
        $this->assertEquals('用户编辑', $dto->items[1]->permName);
    }

    public function test_batch_create_permission_dto_empty_items(): void
    {
        $data = ['items' => []];

        $dto = BatchCreatePermissionDto::fromArray($data);

        $this->assertIsArray($dto->items);
        $this->assertEmpty($dto->items);
    }

    public function test_batch_update_permission_dto_from_array(): void
    {
        $data = [
            'items' => [
                [
                    'id' => 1,
                    'perm_code' => 'updated:add',
                    'perm_name' => 'Updated Add',
                ],
                [
                    'id' => 2,
                    'perm_code' => 'updated:edit',
                    'perm_name' => 'Updated Edit',
                ],
            ],
        ];

        $dto = BatchUpdatePermissionDto::fromArray($data);

        $this->assertIsArray($dto->items);
        $this->assertCount(2, $dto->items);
        $this->assertEquals(1, $dto->items[0]->id);
        $this->assertEquals('updated:add', $dto->items[0]->permCode);
        $this->assertEquals(2, $dto->items[1]->id);
        $this->assertEquals('updated:edit', $dto->items[1]->permCode);
    }

    public function test_batch_update_permission_dto_count(): void
    {
        $data = [
            'items' => [
                ['id' => 1, 'perm_code' => 'test1', 'perm_name' => 'Test1'],
                ['id' => 2, 'perm_code' => 'test2', 'perm_name' => 'Test2'],
                ['id' => 3, 'perm_code' => 'test3', 'perm_name' => 'Test3'],
            ],
        ];

        $dto = BatchUpdatePermissionDto::fromArray($data);

        $this->assertEquals(3, $dto->count());
    }

    public function test_permission_item_dto_to_array(): void
    {
        $dto = new PermissionItemDto(
            permCode: 'test:delete',
            permName: 'Test Delete',
            apiPath: '/api/test/delete',
            httpMethod: 'DELETE'
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('test:delete', $array['permCode']);
        $this->assertEquals('Test Delete', $array['permName']);
        $this->assertEquals('/api/test/delete', $array['apiPath']);
        $this->assertEquals('DELETE', $array['httpMethod']);
    }
}
