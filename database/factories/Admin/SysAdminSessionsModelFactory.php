<?php

declare(strict_types=1);

namespace Database\Factories\Admin;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminSessionsModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysAdminSessionsModel>
 */
class SysAdminSessionsModelFactory extends Factory
{
    protected $model = SysAdminSessionsModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admin_id' => SysAdminModel::factory(),
            'device_type' => $this->faker->randomElement(['web', 'mobile', 'tablet', 'desktop']),
            'device_info' => $this->faker->userAgent(),
            'jwt_token' => hash('sha256', $this->faker->unique()->uuid()),
            'login_ip' => $this->faker->ipv4(),
            'login_time' => now(),
            'last_active_time' => now(),
            'expires_at' => now()->addDays(7),
            'status' => 1,
        ];
    }
}
