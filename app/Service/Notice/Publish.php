<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use Illuminate\Support\Facades\DB;

/**
 * 发布通知
 */
class Publish
{
    public function __construct(
        protected NoticeModel $noticeModel
    ) {}

    public function handle(array $data): bool
    {
        DB::beginTransaction();

        try {
            $notice = $this->noticeModel->find($data['id']);
            !$notice && paramError('通知不存在');

            $notice->status == 1 && paramError('通知已发布');

            // 处理 publish_time 时间戳转换
            $publishTime = $data['publish_time'] ?? now()->timestamp * 1000;
            if (is_numeric($publishTime) && $publishTime > 1000000000) {
                // 13位毫秒时间戳或10位秒时间戳
                $seconds = $publishTime > 1000000000000 ? $publishTime / 1000 : $publishTime;
                $publishTime = date('Y-m-d H:i:s', (int)$seconds);
            }

            $notice->update([
                'status' => 1,
                'publish_time' => $publishTime
            ]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
