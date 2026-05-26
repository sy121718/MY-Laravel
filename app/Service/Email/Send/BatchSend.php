<?php
declare(strict_types=1);

namespace App\Service\Email\Send;

use App\Models\Email\EmailAppConfigModel;
use App\Models\Email\EmailSendRecipientModel;
use App\Models\Email\EmailSendRecordModel;
use Illuminate\Support\Facades\DB;

/**
 * 批量发送邮件
 */
class BatchSend
{
    public function __construct(
        protected EmailAppConfigModel $appConfigModel,
        protected EmailSendRecordModel $recordModel,
        protected EmailSendRecipientModel $recipientModel
    ) {}

    public function handle(array $data): array
    {
        DB::beginTransaction();
        try {
            $recipientCount = count($data['to_list']);

            // 如果没有指定email_app_id，使用默认的应用配置
            if (!isset($data['email_app_id'])) {
                $defaultAppConfig = $this->appConfigModel
                    ->where('is_enabled', 1)
                    ->orderBy('priority', 'desc')
                    ->first();

                !$defaultAppConfig && paramError('没有找到可用的邮件应用配置');

                $data['email_app_id'] = $defaultAppConfig->id;
            }

            $data['recipient_count'] = $recipientCount;
            $data['success_count'] = 0;

            $record = $this->recordModel->create($data);
            !$record && paramError('创建发送记录失败');

            $recipients = [];
            foreach ($data['to_list'] as $email) {
                $recipients[] = [
                    'record_id' => $record->id,
                    'recipient_email' => $email
                ];
            }

            $this->recipientModel->insert($recipients);

            DB::commit();
            return [
                'record_id' => $record->id,
                'recipient_count' => $recipientCount
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
