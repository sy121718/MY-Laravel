<?php

declare(strict_types=1);

namespace Database\Factories\Notice;

use App\Models\Notice\NoticeModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<NoticeModel>
 */
class NoticeModelFactory extends Factory
{
    protected $model = NoticeModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => '通知_' . $this->faker->sentence(3),
            'content' => $this->faker->paragraph(),
            'notice_type' => $this->faker->numberBetween(1, 3), // tinyint(4), 1=system, 2=announcement, 3=urgent
            'is_top' => $this->faker->boolean(20),
            'is_popup' => $this->faker->boolean(30),
            'status' => 0, // 默认为草稿
            'publish_time' => null,
            'expire_time' => $this->faker->dateTimeBetween('+1 week', '+1 month'),
            'read_count' => 0,
            'create_by' => 1,
            'create_time' => now(),
            'update_by' => null,
            'update_time' => null,
        ];
    }

    /**
     * 已发布状态
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 1,
            'publish_time' => now(),
        ]);
    }

    /**
     * 已撤回状态
     */
    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 2,
        ]);
    }
}
