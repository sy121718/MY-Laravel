<?php
declare (strict_types = 1);

namespace App\Models\Role;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;
use App\Models\Menu\SysMenusModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 角色菜单关联模型
 * 对应表：sys_role_menu
 *
 * @property int $id ID
 * @property int $role_id 角色ID
 * @property int $menu_id 菜单ID
 * @property int|null $create_by 创建人ID
 * @property int $create_time 创建时间（毫秒时间戳）
 * @property int|null $update_time 更新时间（毫秒时间戳）
 */
class SysRoleMenuModel extends BaseModel
{
    use HasFactory;

    // Laravel 基本配置
    protected $table = 'sys_role_menu';
    protected $primaryKey = 'id';

    // 完全禁用Laravel的时间戳自动处理
    public $timestamps = false;

    // 表中只有 create_by，没有 update_by 字段，禁用 update_by 自动填充
    protected $autoFillUpdate = false;

    // 批量赋值白名单
    protected $fillable = [
        'role_id', 'menu_id', 'create_by', 'create_time', 'update_time'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 关联到角色
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(SysRoleModel::class, 'role_id', 'id');
    }

    /**
     * 关联到菜单
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(SysMenusModel::class, 'menu_id', 'id');
    }

    /**
     * 创建者
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id');
    }
}
