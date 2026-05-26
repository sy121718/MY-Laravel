<?php

declare(strict_types=1);

namespace App\common\Utils\Dict;

use App\Models\Dict\SysDictModel;
use App\Models\Dict\SysDictItemModel;
use Illuminate\Support\Facades\Cache;

/**
 * 字典缓存工具类
 *
 * 功能：
 * 1. 从数据库加载字典数据
 * 2. 缓存到 Redis（优先）
 * 3. Redis 不可用时降级到 File 缓存
 */
class DictCache
{
    /**
     * 缓存时间（秒）
     */
    private const CACHE_TTL = 86400; // 24小时

    /**
     * 缓存键前缀
     */
    private const CACHE_KEY_PREFIX = 'dict:';
    private const CACHE_KEY_MAP_PREFIX = 'dict_map:';
    private const CACHE_KEY_FIELD_PREFIX = 'dict_field:'; // 表字段字典缓存前缀

    /**
     * 获取字典的所有数据
     *
     * @param string $dictCode 字典编码
     * @return array
     */
    public static function getDictData(string $dictCode): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . $dictCode;

        // 从缓存获取
        $data = Cache::get($cacheKey);
        if ($data !== null) {
            return $data;
        }

        // 从数据库加载
        $dict = SysDictModel::where('dict_code', $dictCode)
            ->where('status', 1)
            ->first();

        if (!$dict) {
            return [];
        }

        $data = SysDictItemModel::where('dict_id', $dict->id)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get(['item_value', 'item_label', 'sort_order', 'status'])
            ->toArray();

        // 存入缓存
        Cache::put($cacheKey, $data, self::CACHE_TTL);

        return $data;
    }

    /**
     * 根据 item_value 获取 item_label
     *
     * @param string $dictCode 字典编码
     * @param string|int $itemValue 字典值
     * @param string|null $default 默认值
     * @return string|null
     */
    public static function getLabel(string $dictCode, string|int $itemValue, ?string $default = null): ?string
    {
        $cacheKey = self::CACHE_KEY_MAP_PREFIX . $dictCode;

        // 从映射缓存获取
        $map = Cache::get($cacheKey);
        if ($map === null) {
            $data = self::getDictData($dictCode);
            $map = [];
            foreach ($data as $item) {
                $map[$item['item_value']] = $item['item_label'];
            }
            Cache::put($cacheKey, $map, self::CACHE_TTL);
        }

        return $map[(string)$itemValue] ?? $default;
    }

    /**
     * 根据表名和字段名获取字典标签
     * 查找 dict_name=表名, dict_code=字段名 的字典配置
     *
     * @param string $tableName 表名
     * @param string $fieldName 字段名
     * @param string|int $itemValue 字段值
     * @param string|null $default 默认值
     * @return string|null
     */
    public static function getLabelByTableField(string $tableName, string $fieldName, string|int $itemValue, ?string $default = null): ?string
    {
        $cacheKey = self::CACHE_KEY_FIELD_PREFIX . $tableName . ':' . $fieldName;

        // 从缓存获取映射
        $map = Cache::get($cacheKey);
        if ($map === null) {
            // 从数据库查找字典：dict_name=表名, dict_code=字段名
            $dict = SysDictModel::where('dict_name', $tableName)
                ->where('dict_code', $fieldName)
                ->where('status', 1)
                ->first();

            if (!$dict) {
                // 没有找到字典配置，缓存空结果避免重复查询
                Cache::put($cacheKey, [], self::CACHE_TTL);
                return $default;
            }

            // 加载字典项
            $data = SysDictItemModel::where('dict_id', $dict->id)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get(['item_value', 'item_label'])
                ->toArray();

            // 构建映射
            $map = [];
            foreach ($data as $item) {
                $map[$item['item_value']] = $item['item_label'];
            }
            Cache::put($cacheKey, $map, self::CACHE_TTL);
        }

        return $map[(string)$itemValue] ?? $default;
    }

    /**
     * 获取所有启用的字典项（用于下拉选择等）
     *
     * @param string $dictCode 字典编码
     * @return array [item_value => item_label, ...]
     */
    public static function getOptions(string $dictCode): array
    {
        $data = self::getDictData($dictCode);
        $options = [];

        foreach ($data as $item) {
            if ($item['status'] == 1) {
                $options[$item['item_value']] = $item['item_label'];
            }
        }

        return $options;
    }

    /**
     * 预热所有字典缓存
     *
     * @return int 加载的字典数量
     */
    public static function warmUp(): int
    {
        $dicts = SysDictModel::where('status', 1)->get();
        $count = 0;

        foreach ($dicts as $dict) {
            self::getDictData($dict->dict_code);
            $count++;
        }

        return $count;
    }

    /**
     * 清除字典缓存
     *
     * @param string|null $dictCode 字典编码，为空则清除所有
     * @return void
     */
    public static function clearCache(?string $dictCode = null): void
    {
        if ($dictCode !== null) {
            Cache::forget(self::CACHE_KEY_PREFIX . $dictCode);
            Cache::forget(self::CACHE_KEY_MAP_PREFIX . $dictCode);
        } else {
            Cache::flush();
        }
    }
}
