<?php

declare(strict_types=1);

namespace Database\Factories\IpBlacklist;

use App\Models\IpBlacklist\IpBlacklistModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<IpBlacklistModel>
 */
class IpBlacklistModelFactory extends Factory
{
    protected $model = IpBlacklistModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $bannedAt = \millisecond();
        $banDuration = fake()->numberBetween(30, 1440); // 30分钟到24小时

        return [
            'ip_address' => fake()->ipv4(),
            'error_type' => fake()->randomElement([
                IpBlacklistModel::ERROR_TYPE_LOGIN_FAILURE,
                IpBlacklistModel::ERROR_TYPE_API_ABUSE,
                IpBlacklistModel::ERROR_TYPE_SQL_INJECTION,
                IpBlacklistModel::ERROR_TYPE_XSS_ATTACK,
                IpBlacklistModel::ERROR_TYPE_OTHER,
            ]),
            'ban_reason' => fake()->sentence(),
            'ban_duration' => $banDuration,
            'banned_at' => $bannedAt,
            'banned_until' => $bannedAt + ($banDuration * 60 * 1000), // 转换为毫秒
            'ban_count' => fake()->numberBetween(1, 10),
            'operator_id' => fake()->boolean(50) ? 1 : null, // 50%概率是手动操作
            'status' => fake()->randomElement([
                IpBlacklistModel::STATUS_ACTIVE,
                IpBlacklistModel::STATUS_EXPIRED,
                IpBlacklistModel::STATUS_MANUAL_LIFTED,
            ]),
            'remark' => fake()->boolean(30) ? fake()->sentence() : null,
            'create_time' => \millisecond(),
            'update_time' => null,
        ];
    }

    /**
     * 生效中的拉黑记录
     */
    public function active(): static
    {
        $bannedAt = \millisecond();
        $banDuration = fake()->numberBetween(30, 1440);

        return $this->state(fn (array $attributes) => [
            'status' => IpBlacklistModel::STATUS_ACTIVE,
            'banned_at' => $bannedAt,
            'banned_until' => $bannedAt + ($banDuration * 60 * 1000),
        ]);
    }

    /**
     * 已失效的拉黑记录
     */
    public function expired(): static
    {
        $bannedAt = \millisecond() - (2 * 24 * 60 * 60 * 1000); // 2天前
        $banDuration = 30;

        return $this->state(fn (array $attributes) => [
            'status' => IpBlacklistModel::STATUS_EXPIRED,
            'banned_at' => $bannedAt,
            'banned_until' => $bannedAt + ($banDuration * 60 * 1000),
        ]);
    }

    /**
     * 登录失败类型
     */
    public function loginFailure(): static
    {
        return $this->state(fn (array $attributes) => [
            'error_type' => IpBlacklistModel::ERROR_TYPE_LOGIN_FAILURE,
        ]);
    }

    /**
     * SQL 注入类型
     */
    public function sqlInjection(): static
    {
        return $this->state(fn (array $attributes) => [
            'error_type' => IpBlacklistModel::ERROR_TYPE_SQL_INJECTION,
        ]);
    }

    /**
     * XSS 攻击类型
     */
    public function xssAttack(): static
    {
        return $this->state(fn (array $attributes) => [
            'error_type' => IpBlacklistModel::ERROR_TYPE_XSS_ATTACK,
        ]);
    }
}
