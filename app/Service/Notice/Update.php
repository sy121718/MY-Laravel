<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use App\Service\Notice\Dto\UpdateNoticeDto;
use Illuminate\Support\Facades\DB;

/**
 * 更新通知
 */
class Update
{
    public function __construct(
        protected NoticeModel $noticeModel
    ) {}

    public function handle(UpdateNoticeDto $dto): bool
    {
        DB::beginTransaction();

        try {
            $notice = $this->noticeModel->find($dto->id);
            !$notice && paramError('通知不存在');

            // 已发布的通知只能修改部分字段
            $updateData = $notice->status == 1
                ? $dto->getPublishedUpdateFields()
                : $dto->toUpdateArray();

            $notice->update($updateData);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
