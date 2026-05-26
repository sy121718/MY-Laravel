<?php
declare(strict_types=1);

namespace App\Service\Attachment;

use App\Models\Attachment\SysAttachmentModel;
use App\Service\Attachment\Dto\UploadAttachmentDto;

/**
 * 上传附件
 */
class Upload
{
    public function __construct(
        protected SysAttachmentModel $attachmentModel
    ) {}

    /**
     * 上传附件
     * @param UploadAttachmentDto $data 附件数据
     * @return array
     */
    public function handle(UploadAttachmentDto $data): array
    {
        empty($data->fileName) && paramError('文件名不能为空');
        empty($data->filePath) && paramError('文件路径不能为空');
        empty($data->fileType) && paramError('文件类型不能为空');

        $dbData = $data->toDbArray();
        $dbData['status'] = 1; // Default status
        $dbData['create_by'] = currentUser('id') ?? 1;
        $dbData['create_time'] = now();

        $attachment = $this->attachmentModel->create($dbData);

        return ['id' => $attachment->id ?? 0];
    }
}
