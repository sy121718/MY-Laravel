<?php

declare(strict_types=1);

namespace Database\Factories\Email;

use App\Models\Email\EmailTemplateModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmailTemplateModelFactory extends Factory
{
    protected $model = EmailTemplateModel::class;

    public function definition(): array
    {
        return [
            'template_name' => fake()->word(),
            'template_code' => 'template_' . fake()->unique()->word(),
            'subject' => fake()->sentence(),
            'content' => fake()->paragraph(),
            'variables' => json_encode([]),
            'status' => 1,
            'create_by' => 1,
            'create_time' => \millisecond(),
            'update_by' => null,
            'update_time' => null,
        ];
    }
}
