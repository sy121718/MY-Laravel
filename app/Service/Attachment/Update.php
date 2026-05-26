<?php
declare(strict_types=1);

namespace App\Service\Attachment;

use App\Models\Attachment\SysAttachmentModel;
use App\Service\Attachment\Dto\UpdateAttachmentDto;

/**
 * 更新附件
 */
class Update
{
    public function __construct(
        protected SysAttachmentModel $attachmentModel
    ) {}

    /**
     * 更新附件
     * @param UpdateAttachmentDto $dto 更新数据
     * @return array
     */
    public function handle(UpdateAttachmentDto $dto): array
    {
        $attachment = $this->attachmentModel->find($dto->id);
        !$attachment && paramError('附件不存在');

        // 检查分类是否存在
        if ($dto->categoryId !== null && $dto->categoryId > 0) {
            $categoryExists = \App\Models\FileCategory\SysFileCategoryModel::where('id', $dto->categoryId)->exists();
            !$categoryExists && paramError('文件分类不存在');
        }

        $updateData = $dto->toDbArrayFiltered();
        unset($updateData['id']); // 移除 id 字段
        $updateData['update_by'] = currentUser('id') ?? 1;
        $updateData['update_time'] = now();

        $attachment->update($updateData);

        return $attachment->fresh()->toArray();
    }
}
