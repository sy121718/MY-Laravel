<?php
declare(strict_types=1);

namespace App\Service\IpBlacklist;

use App\Models\IpBlacklist\IpBlacklistModel;
use App\Service\IpBlacklist\Dto\CreateBanDto;

/**
 * 检查 IP 是否被拉黑
 *
 * 提供可从任何地方调用的静态方法
 * 用于在请求处理前检查 IP 状态
 */
class CheckIp
{
    public function __construct(
        protected IpBlacklistModel $model
    ) {}

    /**
     * 检查 IP 是否被拉黑
     *
     * @param string $ip IP 地址
     * @return array|null 返回拉黑记录，未拉黑返回 null
     */
    public function handle(string $ip): ?array
    {
        $ban = $this->model->activeForIp($ip)->first();

        if (!$ban) {
            return null;
        }

        return CreateBanDto::dbToFront($ban->toArray());
    }

    /**
     * 检查 IP 是否被拉黑（静态方法，便于全局调用）
     *
     * @param string $ip IP 地址
     * @return bool true=已拉黑，false=未拉黑
     */
    public static function isBanned(string $ip): bool
    {
        $model = app(IpBlacklistModel::class);
        return $model->isIpBanned($ip);
    }

    /**
     * 获取 IP 的拉黑信息（静态方法，便于全局调用）
     *
     * @param string $ip IP 地址
     * @return array|null 返回拉黑记录，未拉黑返回 null
     */
    public static function getBanInfo(string $ip): ?array
    {
        $model = app(IpBlacklistModel::class);
        $ban = $model->getActiveBanForIp($ip);

        if (!$ban) {
            return null;
        }

        return CreateBanDto::dbToFront($ban->toArray());
    }

    /**
     * 拉黑 IP（静态方法，便于全局调用）
     *
     * @param string $ip IP 地址
     * @param string $errorType 错误类型
     * @param string|null $reason 拉黑原因
     * @param int|null $duration 拉黑时长（分钟），默认 30
     * @return array 返回拉黑记录
     */
    public static function banIp(
        string $ip,
        string $errorType = 'other',
        ?string $reason = null,
        ?int $duration = null
    ): array {
        $banAction = app(Ban::class);
        $dto = new CreateBanDto(
            ipAddress: $ip,
            errorType: $errorType,
            banReason: $reason,
            banDuration: $duration ?? 30,
            operatorId: currentUser('id'),
        );

        return $banAction->handle($dto);
    }

    /**
     * 解除 IP 拉黑（静态方法，便于全局调用）
     *
     * @param string $ip IP 地址
     * @return int 解除的记录数量
     */
    public static function unbanIp(string $ip): int
    {
        $action = app(Unban::class);
        return $action->unbanByIp($ip);
    }
}
