<?php
declare(strict_types=1);

namespace App\Service\Notice;

use App\Models\Notice\NoticeModel;
use App\Service\Notice\Dto\CreateNoticeDto;
use Illuminate\Support\Facades\DB;

/**
 * 创建通知
 */
class Create
{
    public function __construct(
        protected NoticeModel $noticeModel
    ) {}

    public function handle(CreateNoticeDto $dto): int
    {
        DB::beginTransaction();

        try {
            $data = $this->prepareData($dto);

            $notice = $this->noticeModel->create($data);
            !$notice && paramError('创建通知失败');

            DB::commit();
            return $notice->id;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 准备创建数据
     *
     * @param CreateNoticeDto $dto
     * @return array
     */
    private function prepareData(CreateNoticeDto $dto): array
    {
        $dbData = $dto->toDbArray();
        $dbData['expire_time'] = $this->convertExpireTime($dto->expireTime);
        $dbData['create_by'] = $dto->createBy ?? currentUser('id') ?? 1;

        return $dbData;
    }

    /**
     * 转换过期时间格式
     *
     * @param string|null $expireTime
     * @return string|null
     */
    private function convertExpireTime(?string $expireTime): ?string
    {
        if ($expireTime === null || $expireTime === '') {
            return null;
        }

        // 处理时间戳（10位秒或13位毫秒）
        if (is_numeric($expireTime) && (int)$expireTime > 1000000000) {
            $seconds = (int)$expireTime > 1000000000000 ? (int)$expireTime / 1000 : (int)$expireTime;
            return date('Y-m-d H:i:s', $seconds);
        }

        return $expireTime;
    }
}
