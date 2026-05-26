<?php
declare(strict_types=1);

namespace Tests\Unit\Dto;

use App\common\Dto\BaseDto;
use Tests\TestCase;

/**
 * BaseDto 基类测试
 */
class BaseDtoTest extends TestCase
{
    public function test_base_dto_to_array(): void
    {
        // 创建一个测试用的 DTO 类
        $testDto = new class ('test', 123) extends BaseDto {
            public function __construct(
                public readonly string $name,
                public readonly int $value
            ) {}
        };

        $array = $testDto->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('name', $array);
        $this->assertArrayHasKey('value', $array);
        $this->assertEquals('test', $array['name']);
        $this->assertEquals(123, $array['value']);
    }

    public function test_base_dto_from_array(): void
    {
        // 创建一个支持 fromArray 的测试 DTO
        $testDto = TestableDto::fromArray([
            'name' => 'test',
            'value' => 456,
        ]);

        $this->assertEquals('test', $testDto->name);
        $this->assertEquals(456, $testDto->value);
    }
}

/**
 * 可测试的 DTO 类
 */
class TestableDto extends BaseDto
{
    public function __construct(
        public readonly string $name,
        public readonly int $value
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: $data['name'] ?? '',
            value: $data['value'] ?? 0
        );
    }
}
