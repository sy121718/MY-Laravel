<?php

declare(strict_types=1);

namespace App\Models\FileCategory;

use App\Models\BaseModel;

/**
 * 文件分类模型
 */
class SysFileCategoryModel extends BaseModel
{
    protected $table = 'sys_file_category';

    protected $fillable = [
        'category_name',
        'category_code',
        'parent_id',
        'sort_order',
        'icon',
        'status',
        'create_by',
        'update_by',
        'create_time',
        'update_time',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'parent_id' => 'integer',
        'sort_order' => 'integer',
        'status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
    ];
}
