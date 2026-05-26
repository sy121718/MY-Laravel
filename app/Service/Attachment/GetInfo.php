<?php
declare(strict_types=1);

namespace App\Service\Attachment;

use App\Models\Attachment\SysAttachmentModel;

/**
 * 获取附件详情
 */
class GetInfo
{
    public function __construct(
        protected SysAttachmentModel $attachmentModel
    ) {}

    /**
     * 获取详情
     * @param int $id 附件ID
     * @return array 附件信息
     */
    public function handle(int $id): array
    {
        $attachment = $this->attachmentModel
            ->with(['category', 'creator'])
            ->find($id);

        !$attachment && paramError('附件不存在');

        return $attachment->toArray();
    }
}
