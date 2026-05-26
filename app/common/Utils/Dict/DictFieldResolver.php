<?php

declare(strict_types=1);

namespace App\common\Utils\Dict;

use App\Models\Dict\SysDictModel;
use Illuminate\Support\Facades\Cache;

/**
 * 字典字段解析器
 *
 * 负责处理模型字段的字典映射，包括：
 * 1. 自动加载表的字典字段配置
 * 2. 提供字段值到标签的转换
 * 3. 支持动态访问 xxx_text 属性
 */
class DictFieldResolver
{
    /**
     * 缓存时间（秒）
     */
    private const CACHE_TTL = 86400; // 24小时

    /**
     * 表字典字段缓存（每个表只查询一次）
     * @var array<string, array<int, string>>
     */
    private static array $dictFieldsCache = [];

    /**
     * 获取指定表的字典字段列表
     *
     * @param string $tableName 表名
     * @return array<int, string> 字段名数组
     */
    public static function getDictFields(string $tableName): array
    {
        // 使用静态缓存，每个表只查询一次
        if (!isset(self::$dictFieldsCache[$tableName])) {
            self::$dictFieldsCache[$tableName] = SysDictModel::where('dict_name', $tableName)
                ->where('status', 1)
                ->pluck('dict_code')
                ->toArray();
        }

        return self::$dictFieldsCache[$tableName];
    }

    /**
     * 检查字段是否为字典字段
     *
     * @param string $tableName 表名
     * @param string $fieldName 字段名
     * @return bool
     */
    public static function isDictField(string $tableName, string $fieldName): bool
    {
        $dictFields = self::getDictFields($tableName);
        return in_array($fieldName, $dictFields, true);
    }

    /**
     * 获取字段对应的字典标签
     *
     * @param string $tableName 表名
     * @param string $fieldName 字段名
     * @param mixed $value 字段值
     * @param string|null $default 默认值
     * @return string|null
     */
    public static function getLabel(string $tableName, string $fieldName, mixed $value, ?string $default = null): ?string
    {
        if ($value === null) {
            return $default;
        }

        return DictCache::getLabelByTableField(
            $tableName,
            $fieldName,
            $value,
            $default ?? (string)$value
        );
    }

    /**
     * 解析属性名，判断是否为字典文本字段
     *
     * @param string $key 属性名
     * @return array{field: string, isDictField: bool}
     */
    public static function parseAttributeKey(string $key): array
    {
        if (!str_ends_with($key, '_text')) {
            return ['field' => '', 'isDictField' => false];
        }

        $field = str_replace('_text', '', $key);
        return ['field' => $field, 'isDictField' => true];
    }

    /**
     * 解析方法名，判断是否为字典访问器
     *
     * @param string $method 方法名
     * @return array{field: string, isAccessor: bool}
     */
    public static function parseAccessorMethod(string $method): array
    {
        // 匹配 getStatusTextAttribute(), getIsAdminTextAttribute() 等
        if (!preg_match('/^get([A-Z][a-zA-Z0-9]+)TextAttribute$/', $method, $matches)) {
            return ['field' => '', 'isAccessor' => false];
        }

        // Laravel 将 snake_case 转换为 studly case，需要转回 snake_case
        $studlyField = $matches[1]; // 如: IsAdmin, Status
        $snakeField = \Illuminate\Support\Str::snake($studlyField); // is_admin, status

        return ['field' => $snakeField, 'isAccessor' => true];
    }

    /**
     * 清除字典字段缓存
     *
     * @param string|null $tableName 表名，为空则清除所有
     * @return void
     */
    public static function clearCache(?string $tableName = null): void
    {
        if ($tableName !== null) {
            unset(self::$dictFieldsCache[$tableName]);
        } else {
            self::$dictFieldsCache = [];
        }
    }
}
