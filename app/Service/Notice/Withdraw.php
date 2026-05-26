<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use Illuminate\Support\Facades\DB;

/**
 * 撤回通知
 */
class Withdraw
{
    public function __construct(
        protected NoticeModel $noticeModel
    ) {}

    public function handle(int $id): bool
    {
        DB::beginTransaction();

        try {
            $notice = $this->noticeModel->find($id);
            !$notice && paramError('通知不存在');

            $notice->status != 1 && paramError('只能撤回已发布的通知');

            $notice->update(['status' => 2]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
