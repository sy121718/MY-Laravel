<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Domains\System\Email\SendEmail;
use App\Models\Admin\SysAdminModel;
use App\Models\Notice\NoticeModel;
use Illuminate\Support\Facades\DB;

/**
 * 发送通知邮件
 */
class SendNoticeEmail
{
    public function __construct(
        protected NoticeModel $noticeModel,
        protected SysAdminModel $adminModel,
        protected SendEmail $sendEmailAction
    ) {}

    public function handle(array $data): array
    {
        DB::beginTransaction();

        try {
            $noticeId = $data['notice_id'];
            $userIds = $data['user_ids'] ?? [];

            $notice = $this->noticeModel->find($noticeId);
            !$notice && paramError('通知不存在');

            // 获取用户邮箱
            $emails = $this->adminModel
                ->whereIn('id', $userIds)
                ->where('email', '<>', '')
                ->pluck('email')
                ->toArray();

            empty($emails) && paramError('没有找到有效的用户邮箱');

            // 发送邮件
            $successCount = 0;
            foreach ($emails as $email) {
                try {
                    $this->sendEmailAction->handle([
                        'to' => $email,
                        'subject' => $notice->title,
                        'content' => $notice->content,
                        'template_id' => $data['template_id'] ?? null
                    ]);
                    $successCount++;
                } catch (\Exception $e) {
                    // 记录失败但继续发送其他邮件
                    continue;
                }
            }

            DB::commit();

            return [
                'total_count' => count($emails),
                'success_count' => $successCount,
                'failed_count' => count($emails) - $successCount
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
