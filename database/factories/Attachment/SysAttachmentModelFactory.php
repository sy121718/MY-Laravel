<?php

declare(strict_types=1);

namespace Database\Factories\Attachment;

use App\Models\Attachment\SysAttachmentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<SysAttachmentModel>
 */
class SysAttachmentModelFactory extends Factory
{
    protected $model = SysAttachmentModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileName = fake()->word() . '.' . fake()->fileExtension();
        $filePath = 'uploads/' . date('Y/m') . '/' . $fileName;
        $fileType = fake()->randomElement(['image', 'document', 'video', 'other']);

        return [
            'category_id' => null,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_size' => fake()->numberBetween(1024, 10485760), // 1KB - 10MB
            'file_type' => $fileType,
            'mime_type' => fake()->mimeType(),
            'extension' => fake()->fileExtension(),
            'storage_type' => fake()->randomElement(['local', 'oss', 'oss-cdn']),
            'storage_path' => $filePath,
            'url' => '/storage/' . $filePath,
            'md5' => fake()->md5(),
            'extra_info' => null,
            'download_count' => fake()->numberBetween(0, 1000),
            'status' => fake()->boolean(90) ? 1 : 0,
            'create_by' => 1,
            'create_time' => \millisecond(),
            'update_by' => null,
            'update_time' => null,
        ];
    }

    /**
     * 图片类型
     */
    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_type' => 'image',
            'mime_type' => fake()->randomElement(['image/jpeg', 'image/png', 'image/gif', 'image/webp']),
            'extension' => fake()->randomElement(['jpg', 'jpeg', 'png', 'gif', 'webp']),
        ]);
    }

    /**
     * 文档类型
     */
    public function document(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_type' => 'document',
            'mime_type' => fake()->randomElement(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']),
            'extension' => fake()->randomElement(['pdf', 'doc', 'docx']),
        ]);
    }

    /**
     * 启用状态
     */
    public function enabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 1,
        ]);
    }
}
