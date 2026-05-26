<?php

declare(strict_types=1);

namespace Database\Factories\Admin;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminSocialModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysAdminSocialModel>
 */
class SysAdminSocialModelFactory extends Factory
{
    protected $model = SysAdminSocialModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admin_id' => SysAdminModel::factory(),
            'provider_code' => $this->faker->randomElement(['wechat', 'qq', 'weibo', 'github', 'google']),
            'open_id' => $this->faker->uuid(),
            'union_id' => $this->faker->uuid(),
            'access_token' => $this->faker->uuid(),
            'refresh_token' => $this->faker->uuid(),
            'bind_time' => now(),
            'last_login_time' => now(),
            'status' => 1,
        ];
    }
}
