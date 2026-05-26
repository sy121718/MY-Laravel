<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\BaseRequest;
use App\Service\Attachment\Dto\UploadAttachmentDto;
use App\Service\Attachment\Dto\UpdateAttachmentDto;

/**
 * 附件验证器
 * 字段定义来源 DTO：UploadAttachmentDto, UpdateAttachmentDto
 */
class AttachmentRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 获取关联的 DTO 类名
     */
    protected function getDtoClass(): ?string
    {
        $method = $this->method();
        $hasId = (bool) $this->input('id');

        return match(true) {
            $method === 'POST' && !$hasId => UploadAttachmentDto::class,
            $method === 'POST' && $hasId => UpdateAttachmentDto::class,
            $method === 'PUT' || $method === 'PATCH' => UpdateAttachmentDto::class,
            default => null,
        };
    }

    public function rules(): array
    {
        $method = $this->method();

        // GET - 查询
        if ($method === 'GET') {
            return array_merge(
                $this->getPaginationRules(),
                $this->getSearchRules(),
                $this->getStatusRules(),
                [
                    'category_id' => 'nullable|integer|min:1',
                    'file_type' => 'nullable|string|max:20',
                    'storage_type' => 'nullable|string|max:20',
                    'sort_field' => 'nullable|string|in:id,file_size,download_count,create_time',
                ]
            );
        }

        // POST - 上传
        if ($method === 'POST' && !$this->input('id')) {
            return [
                'file_name' => 'required|string|max:255',
                'file_path' => 'required|string|max:500',
                'file_size' => 'required|integer|min:0',
                'file_type' => 'required|string|max:20',
                'mime_type' => 'nullable|string|max:100',
                'extension' => 'nullable|string|max:10',
                'storage_type' => 'nullable|string|max:20',
                'storage_path' => 'nullable|string|max:500',
                'url' => 'nullable|string|max:500',
                'md5' => 'nullable|string|max:32',
                'category_id' => 'nullable|integer|min:1|exists:sys_file_category,id',
                'extra_info' => 'nullable|array',
                'status' => 'nullable|in:0,1',
            ];
        }

        // PUT/PATCH - 更新
        return [
            'id' => 'required|integer|min:1|exists:sys_attachment,id',
            'file_name' => 'nullable|string|max:255',
            'file_type' => 'nullable|string|max:20',
            'category_id' => 'nullable|integer|min:1|exists:sys_file_category,id',
            'mime_type' => 'nullable|string|max:100',
            'extension' => 'nullable|string|max:10',
            'storage_type' => 'nullable|string|max:20',
            'storage_path' => 'nullable|string|max:500',
            'url' => 'nullable|string|max:500',
            'extra_info' => 'nullable|array',
            'status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'file_name.required' => '文件名不能为空',
            'file_path.required' => '文件路径不能为空',
            'file_size.required' => '文件大小不能为空',
            'file_type.required' => '文件类型不能为空',
            'id.required' => 'ID不能为空',
            'id.exists' => '附件不存在',
            'category_id.exists' => '文件分类不存在',
        ];
    }

    protected function prepareForValidationInternal(): void
    {
        if ($this->route('id')) {
            $this->merge(['id' => $this->route('id')]);
        }
    }
}
