<?php
declare(strict_types=1);

namespace App\common\Dto;

/**
 * DTO 基类 - 严格模式字段映射
 *
 * 所有 DTO 类应继承此基类，必须明确定义所有字段的映射关系
 *
 * 严格模式规则：
 * 1. 必须定义所有字段映射，不允许自动转换
 * 2. 输入数据只接受已定义的前端字段
 * 3. 输出数据只包含已定义的字段
 * 4. DTO 属性名使用前端字段的 camelCase 形式
 */
abstract class BaseDto
{
    /**
     * 字段映射表：前端字段名 → 数据库字段名
     *
     * 子类必须重写此属性定义所有字段的映射关系
     *
     * @example [
     *     'u_name' => 'user_name',  // 前端 u_name → DTO $uName → 数据库 user_name
     *     'mail' => 'email',        // 前端 mail → DTO $mail → 数据库 email
     *     'mobile' => 'phone',      // 前端 mobile → DTO $mobile → 数据库 phone
     *     'role_ids' => 'role_ids', // 前端 role_ids → DTO $roleIds → 数据库 role_ids
     * ]
     * @var array<string, string>
     */
    protected static array $fields = [];

    /**
     * 从前端数组创建 DTO 实例（严格模式）
     *
     * 只接受已定义的前端字段，未定义字段将被忽略
     * DTO 属性名使用前端字段的 camelCase 形式
     *
     * @param array $data 前端传入的原始数组
     * @return static DTO 实例
     */
    public static function fromArray(array $data): static
    {
        $dtoData = [];

        // 严格模式：只处理已定义的前端字段
        foreach (static::$fields as $frontField => $dbField) {
            if (array_key_exists($frontField, $data)) {
                // DTO 属性名 = 前端字段转 camelCase
                $dtoProp = self::toCamel($frontField);
                $dtoData[$dtoProp] = $data[$frontField];
            }
        }

        return new static(...$dtoData);
    }

    /**
     * 转换为前端数组格式（严格模式）
     *
     * 只输出已定义的前端字段
     *
     * @return array 前端字段格式的数组
     */
    public function toFrontArray(): array
    {
        $dtoData = $this->toArray();
        $result = [];

        // 严格模式：只输出已定义的前端字段
        foreach (static::$fields as $frontField => $dbField) {
            $dtoProp = self::toCamel($frontField);
            if (array_key_exists($dtoProp, $dtoData)) {
                $result[$frontField] = $dtoData[$dtoProp];
            }
        }

        return $result;
    }

    /**
     * 转换为数组（DTO 属性名格式，camelCase）
     *
     * @return array 数组形式的数据
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * 转换为数据库数组格式（严格模式）
     *
     * 只输出已定义的数据库字段，用于直接传给 Model 的 create/update 方法
     *
     * @return array 数据库字段格式的数组
     */
    public function toDbArray(): array
    {
        $dtoData = $this->toArray();
        $result = [];

        // 严格模式：只输出已定义的数据库字段
        foreach (static::$fields as $frontField => $dbField) {
            $dtoProp = self::toCamel($frontField);
            if (array_key_exists($dtoProp, $dtoData)) {
                $result[$dbField] = $dtoData[$dtoProp];
            }
        }

        return $result;
    }

    /**
     * 转换为数据库数组格式（严格模式，过滤 null 值）
     *
     * 用于部分更新场景，只传递非 null 字段
     *
     * @return array 过滤后的数据库字段数组
     */
    public function toDbArrayFiltered(): array
    {
        return array_filter(
            $this->toDbArray(),
            fn($value) => $value !== null
        );
    }

    /**
     * 将字符串转换为 camelCase 格式
     *
     * 支持以下输入格式：
     * - snake_case: role_ids → roleIds
     * - camelCase: mobile → mobile
     * - 已 camelCase: userId → userId
     *
     * @param string $str 输入字符串
     * @return string camelCase 格式
     */
    protected static function toCamel(string $str): string
    {
        // 如果已经是 camelCase（没有下划线），直接返回
        if (!str_contains($str, '_')) {
            return $str;
        }
        // snake_case 转 camelCase
        return lcfirst(str_replace('_', '', ucwords($str, '_')));
    }

    /**
     * 将数据库数据转换为前端数组格式（静态方法）
     *
     * 用于 Action 返回数据时，将 Model 的数据库字段格式转换为前端字段格式
     *
     * @param array $dbData 数据库字段格式的数组
     * @return array 前端字段格式的数组
     */
    public static function dbToFront(array $dbData): array
    {
        $result = [];

        // 严格模式：只输出已定义的前端字段
        foreach (static::$fields as $frontField => $dbField) {
            if (array_key_exists($dbField, $dbData)) {
                $result[$frontField] = $dbData[$dbField];
            }
        }

        return $result;
    }

    // ========================================================================
    // 验证器辅助方法
    // ========================================================================

    /**
     * 获取所有前端字段名
     *
     * 用于验证器获取需要验证的字段列表
     *
     * @return array<string> 前端字段名数组
     */
    public static function getFrontFields(): array
    {
        return array_keys(static::$fields);
    }

    /**
     * 获取前端字段到数据库字段的完整映射
     *
     * @return array<string, string> 字段映射表
     */
    public static function getFieldMap(): array
    {
        return static::$fields;
    }

    /**
     * 根据前端字段名获取数据库字段名
     *
     * @param string $frontField 前端字段名
     * @return string|null 数据库字段名，不存在返回 null
     */
    public static function getDbField(string $frontField): ?string
    {
        return static::$fields[$frontField] ?? null;
    }

    /**
     * 检查前端字段是否已定义
     *
     * @param string $frontField 前端字段名
     * @return bool
     */
    public static function hasField(string $frontField): bool
    {
        return isset(static::$fields[$frontField]);
    }
}
