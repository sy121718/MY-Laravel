<?php
declare(strict_types=1);

namespace App\Service\Attachment;

use App\Models\Attachment\SysAttachmentModel;

/**
 * 删除附件
 */
class Delete
{
    public function __construct(
        protected SysAttachmentModel $attachmentModel
    ) {}

    /**
     * 删除附件
     * @param int $id 附件ID
     * @return bool
     */
    public function handle(int $id): bool
    {
        $attachment = $this->attachmentModel->find($id);
        !$attachment && paramError('附件不存在');

        $attachment->delete();

        return true;
    }
}
