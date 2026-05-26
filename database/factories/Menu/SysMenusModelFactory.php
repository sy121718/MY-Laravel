<?php

declare(strict_types=1);

namespace Database\Factories\Menu;

use App\Models\Menu\SysMenusModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysMenusModel>
 */
class SysMenusModelFactory extends Factory
{
    protected $model = SysMenusModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_code' => 'MENU_' . $this->faker->unique()->lexify('????'),
            'menu_name' => '菜单_' . $this->faker->word(),
            'parent_id' => 0,
            'type' => $this->faker->numberBetween(0, 2), // tinyint(4), 0=menu, 1=button, 2=link
            'title' => $this->faker->word(),
            'path' => '/' . $this->faker->word(),
            'component' => $this->faker->word() . '/' . $this->faker->word(),
            'external_url' => null,
            'icon' => $this->faker->randomElement(['icon-home', 'icon-user', 'icon-setting']),
            'sort_order' => $this->faker->numberBetween(0, 100),
            'status' => 1,
            'is_hidden' => 0,
            'is_public' => 0,
            'create_by' => 1,
            'create_time' => now(),
            'update_by' => null,
            'update_time' => null,
        ];
    }
}
