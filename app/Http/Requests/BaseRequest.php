<?php
declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request 基类 - 提供 DTO 字段对接能力
 *
 * 所有 Request 类应继承此基类，以便与 DTO 字段定义保持同步
 * validated() 方法会自动将前端字段名转换为数据库字段名
 */
abstract class BaseRequest extends FormRequest
{
    /**
     * 获取关联的 DTO 类名
     *
     * 子类可重写此方法指定对应的 DTO 类
     *
     * @return string|null DTO 类名，如 'App\Service\Admin\Manage\Dto\CreateAdminDto'
     */
    protected function getDtoClass(): ?string
    {
        return null;
    }

    /**
     * 验证 Request 中使用的字段是否在 DTO 中定义
     *
     * 如果字段未在 DTO 中定义，记录警告
     *
     * @return void
     */
    protected function validateFieldsWithDto(): void
    {
        $dtoClass = $this->getDtoClass();
        if (!$dtoClass || !class_exists($dtoClass)) {
            return;
        }

        $dtoFields = $dtoClass::getFrontFields();
        $rules = $this->rules();
        $ruleFields = array_keys($rules);

        // 检查是否有验证器字段未在 DTO 中定义
        $undefinedFields = array_diff($ruleFields, $dtoFields);

        if (!empty($undefinedFields)) {
            // 可以记录日志或抛出异常
            // logger()->warning("验证器字段未在 DTO 中定义", [
            //     'request' => get_class($this),
            //     'dto' => $dtoClass,
            //     'undefined_fields' => $undefinedFields
            // ]);
        }
    }

    /**
     * 准备验证数据 - 验证字段与 DTO 的一致性
     */
    protected function prepareForValidation(): void
    {
        $this->validateFieldsWithDto();

        // 调用子类的准备方法
        if (method_exists($this, 'prepareForValidationInternal')) {
            $this->prepareForValidationInternal();
        }
    }

    /**
     * 获取验证后的数据（重写父类方法，自动转换字段名）
     *
     * 此方法会根据 DTO 的字段映射配置，自动将前端字段名转换为数据库字段名
     * 业务层接收到的数据都是数据库字段名，可以直接用于 filter/search/sort
     *
     * @param string|null $key 键名
     * @param mixed $default 默认值
     * @return array 数据库字段名格式的验证数据
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        // 如果请求了单个键，直接返回
        if ($key !== null) {
            return $data;
        }

        // 获取 DTO 字段映射
        $dtoClass = $this->getDtoClass();
        if (!$dtoClass || !class_exists($dtoClass)) {
            // 没有关联 DTO，直接返回原数据
            return $data;
        }

        return $this->convertFields($data);
    }

    /**
     * 转换字段名（前端 → 数据库）
     *
     * @param array $data 原始数据
     * @return array 转换后的数据
     */
    protected function convertFields(array $data): array
    {
        $dtoClass = $this->getDtoClass();
        $fieldMap = $dtoClass::getFieldMap();
        $result = [];

        // 保留系统查询参数（不转换）
        $systemKeys = ['search', 'page', 'limit'];

        foreach ($data as $key => $value) {
            // 系统参数直接保留
            if (in_array($key, $systemKeys, true)) {
                $result[$key] = $value;
                continue;
            }

            // sort 参数特殊处理
            if ($key === 'sort' && is_array($value)) {
                $result['sort'] = $this->convertSortFields($value, $fieldMap);
                continue;
            }

            // 其他字段进行映射转换
            $dbField = $fieldMap[$key] ?? $key;
            $result[$dbField] = $value;
        }

        return $result;
    }

    /**
     * 转换 sort 参数中的字段名
     *
     * @param array $sort sort 数组，包含 field 和 direction
     * @param array $fieldMap 字段映射表
     * @return array 转换后的 sort 数组
     */
    protected function convertSortFields(array $sort, array $fieldMap): array
    {
        if (!isset($sort['field'])) {
            return $sort;
        }

        $frontField = $sort['field'];
        $dbField = $fieldMap[$frontField] ?? $frontField;

        return [
            'field' => $dbField,
            'direction' => $sort['direction'] ?? 'asc',
        ];
    }

    /**
     * 获取通用分页验证规则
     *
     * 子类可在 rules() 方法中合并这些规则：
     * return array_merge($this->getPaginationRules(), [...]);
     *
     * @return array 分页验证规则
     */
    protected function getPaginationRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'sort_field' => 'nullable|string',
            'sort_direction' => 'nullable|in:asc,desc',
        ];
    }

    /**
     * 获取通用搜索验证规则
     *
     * @return array 搜索验证规则
     */
    protected function getSearchRules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
        ];
    }

    /**
     * 获取通用状态验证规则
     *
     * @return array 状态验证规则
     */
    protected function getStatusRules(): array
    {
        return [
            'status' => 'nullable|in:0,1',
        ];
    }
}
