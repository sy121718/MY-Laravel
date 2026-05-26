<?php
declare(strict_types=1);

namespace App\common\Utils\Model;

/**
 * 字段内容映射 Trait
 *
 * 为模型提供字段值到文字描述的映射功能
 * 常用于将数据库中的数字值转换为友好的文字描述
 */
trait FieldMapTrait
{
    /**
     * 字段映射表
     *
     * 格式：'field_name' => [value => 'description']
     * 示例：
     * [
     *     'status' => [0 => '禁用', 1 => '启用', 2 => '已删除'],
     *     'type' => [0 => '目录', 1 => '菜单', 2 => '按钮'],
     * ]
     *
     * @var array<string, array<int|string, string>>
     */
    protected array $fieldMaps = [];

    /**
     * 获取字段映射表
     *
     * 子类应重写此方法定义字段映射
     *
     * @return array<string, array<int|string, string>>
     */
    public function getFieldMaps(): array
    {
        return $this->fieldMaps;
    }

    /**
     * 获取指定字段的映射值
     *
     * @param string $field 字段名
     * @param mixed $value 字段值
     * @return string 映射后的描述，未找到返回原值
     */
    public function getFieldLabel(string $field, mixed $value): string
    {
        $maps = $this->getFieldMaps();

        if (!isset($maps[$field])) {
            return (string) $value;
        }

        return $maps[$field][$value] ?? (string) $value;
    }

    /**
     * 获取指定字段的所有映射项
     *
     * @param string $field 字段名
     * @return array<int|string, string> 映射数组，未找到返回空数组
     */
    public function getFieldOptions(string $field): array
    {
        return $this->getFieldMaps()[$field] ?? [];
    }

    /**
     * 将模型数据中的指定字段转换为标签
     *
     * @param array $data 原始数据
     * @param array<string, string> $fields 要转换的字段映射 ['field' => 'label_field']
     *                                    例如：['status' => 'status_text']
     * @return array 添加了标签字段的数据
     */
    public function addFieldLabels(array $data, array $fields): array
    {
        foreach ($fields as $field => $labelField) {
            if (isset($data[$field])) {
                $data[$labelField] = $this->getFieldLabel($field, $data[$field]);
            }
        }

        return $data;
    }

    /**
     * 批量添加字段标签（使用默认后缀 _text）
     *
     * @param array $data 原始数据
     * @param array<string> $fields 要转换的字段名数组
     * @return array 添加了标签字段的数据
     */
    public function addDefaultFieldLabels(array $data, array $fields): array
    {
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $data[$field . '_text'] = $this->getFieldLabel($field, $data[$field]);
            }
        }

        return $data;
    }
}
