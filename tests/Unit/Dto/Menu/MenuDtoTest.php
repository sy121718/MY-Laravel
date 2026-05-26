<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\Menu;

use App\Service\Menu\Dto\CreateMenuDto;
use App\Service\Menu\Dto\UpdateMenuDto;
use Tests\TestCase;

/**
 * Menu DTO 测试
 */
class MenuDtoTest extends TestCase
{
    public function test_create_menu_dto_from_array(): void
    {
        $data = [
            'menu_code' => 'test_menu',
            'menu_name' => 'Test Menu',
            'parent_id' => 0,
            'type' => 2,
            'title' => 'Test Title',
            'path' => '/test',
            'component' => 'TestComponent',
            'icon' => 'test-icon',
            'status' => 1,
            'is_hidden' => 0,
            'is_public' => 0,
            'sort_order' => 100,
            'permission_ids' => [1, 2, 3],
        ];

        $dto = CreateMenuDto::fromArray($data);

        $this->assertEquals('test_menu', $dto->menuCode);
        $this->assertEquals('Test Menu', $dto->menuName);
        $this->assertEquals(0, $dto->parentId);
        $this->assertEquals(2, $dto->type);
        $this->assertEquals('Test Title', $dto->title);
        $this->assertEquals('/test', $dto->path);
        $this->assertEquals('TestComponent', $dto->component);
        $this->assertEquals('test-icon', $dto->icon);
        $this->assertEquals(1, $dto->status);
        $this->assertEquals(0, $dto->isHidden);
        $this->assertEquals(0, $dto->isPublic);
        $this->assertEquals(100, $dto->sortOrder);
        $this->assertEquals([1, 2, 3], $dto->permissionIds);
    }

    public function test_create_menu_dto_with_defaults(): void
    {
        $data = [
            'menu_code' => 'simple_menu',
            'menu_name' => 'Simple Menu',
        ];

        $dto = CreateMenuDto::fromArray($data);

        $this->assertEquals('simple_menu', $dto->menuCode);
        $this->assertEquals('Simple Menu', $dto->menuName);
        $this->assertNull($dto->parentId);
        $this->assertNull($dto->type);
        $this->assertEquals(1, $dto->status); // 默认值
        $this->assertEquals(0, $dto->isHidden); // 默认值
        $this->assertEquals(0, $dto->isPublic); // 默认值
        $this->assertEquals([], $dto->permissionIds); // 默认空数组
    }

    public function test_create_menu_dto_with_external_url(): void
    {
        $data = [
            'menu_code' => 'external_link',
            'menu_name' => 'External Link',
            'type' => 3,
            'external_url' => 'https://example.com',
        ];

        $dto = CreateMenuDto::fromArray($data);

        $this->assertEquals('external_link', $dto->menuCode);
        $this->assertEquals(3, $dto->type);
        $this->assertEquals('https://example.com', $dto->externalUrl);
    }

    public function test_update_menu_dto_from_array(): void
    {
        $data = [
            'id' => 1,
            'menu_code' => 'updated_menu',
            'menu_name' => 'Updated Menu',
            'status' => 0,
            'is_hidden' => 1,
        ];

        $dto = UpdateMenuDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('updated_menu', $dto->menuCode);
        $this->assertEquals('Updated Menu', $dto->menuName);
        $this->assertEquals(0, $dto->status);
        $this->assertEquals(1, $dto->isHidden);
    }

    public function test_update_menu_dto_partial_update(): void
    {
        $data = [
            'id' => 1,
            'title' => 'Partial Update Title',
        ];

        $dto = UpdateMenuDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('Partial Update Title', $dto->title);
        $this->assertNull($dto->menuCode);
        $this->assertNull($dto->menuName);
        $this->assertEquals([], $dto->permissionIds);
    }

    public function test_update_menu_dto_to_array(): void
    {
        $dto = new UpdateMenuDto(
            id: 1,
            menuCode: 'array_test',
            menuName: 'Array Test',
            type: 2,
            status: 1,
            permissionIds: [10, 20]
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals('array_test', $array['menuCode']);
        $this->assertEquals('Array Test', $array['menuName']);
        $this->assertEquals(2, $array['type']);
        $this->assertEquals([10, 20], $array['permissionIds']);
    }
}
