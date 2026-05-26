<?php
declare(strict_types=1);

namespace App\Service\IpBlacklist;

use App\Models\IpBlacklist\IpBlacklistModel;
use App\Service\IpBlacklist\Dto\CreateBanDto;
use Carbon\Carbon;

/**
 * 拉黑 IP
 *
 * 负责将 IP 地址添加到拉黑列表
 * 支持自动拉黑和手动拉黑
 */
class Ban
{
    public function __construct(
        protected IpBlacklistModel $model
    ) {}

    /**
     * 执行 IP 拉黑
     *
     * @param CreateBanDto $dto 拉黑数据
     * @return array 返回拉黑记录信息
     */
    public function handle(CreateBanDto $dto): array
    {
        // 检查 IP 是否已被拉黑且仍在生效期内
        $existingBan = $this->model->activeForIp($dto->ipAddress)->first();

        // 如果已存在生效中的拉黑记录，延长拉黑时间
        if ($existingBan) {
            return $this->extendExistingBan($existingBan, $dto);
        }

        // 创建新的拉黑记录
        return $this->createNewBan($dto);
    }

    /**
     * 延长现有拉黑记录
     *
     * @param IpBlacklistModel $existingBan 现有拉黑记录
     * @param CreateBanDto $dto 拉黑数据
     * @return array
     */
    private function extendExistingBan(IpBlacklistModel $existingBan, CreateBanDto $dto): array
    {
        $currentUntil = $existingBan->banned_until ? Carbon::parse($existingBan->banned_until) : now();
        $newUntil = $currentUntil->addMinutes($dto->banDuration);

        $existingBan->update([
            'banned_until' => $newUntil,
            'ban_count' => $existingBan->ban_count + 1,
            'update_time' => now(),
        ]);

        return CreateBanDto::dbToFront($existingBan->fresh()->toArray());
    }

    /**
     * 创建新的拉黑记录
     *
     * @param CreateBanDto $dto 拉黑数据
     * @return array
     */
    private function createNewBan(CreateBanDto $dto): array
    {
        $bannedAt = now();
        $bannedUntil = $bannedAt->copy()->addMinutes($dto->banDuration);

        $dbData = array_merge($dto->toDbArray(), [
            'banned_at' => $bannedAt,
            'banned_until' => $bannedUntil,
            'ban_count' => 1,
            'status' => IpBlacklistModel::STATUS_ACTIVE,
        ]);

        $record = $this->model->create($dbData);

        return CreateBanDto::dbToFront($record->toArray());
    }
}
