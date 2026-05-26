<?php
declare (strict_types = 1);

namespace App\Models\Menu;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use App\Models\Permission\SysPermissionDictModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 菜单权限关联模型
 * 对应表：sys_menu_permission
 *
 * @property int $id ID
 * @property int $menu_id 菜单ID
 * @property int $permission_id 权限ID
 * @property int|null $create_by 创建人ID
 * @property int $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_by 更新人ID
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysMenuPermissionModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'sys_menu_permission';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'menu_id', 'permission_id', 'create_by', 'update_by', 'update_time','create_time'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 关联到菜单
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(SysMenusModel::class, 'menu_id', 'id');
    }

    /**
     * 关联到权限
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(SysPermissionDictModel::class, 'permission_id', 'id');
    }

    /**
     * 创建者 - 只返回ID和用户名
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }

    /**
     * 更新者 - 只返回ID和用户名
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'update_by', 'id')
            ->select(['sys_admin.id', 'sys_admin.username']);
    }
}
