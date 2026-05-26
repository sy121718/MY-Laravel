<?php

namespace App\Models\Admin;

use App\Models\BaseModel;
use App\Models\Role\SysRoleModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * 系统管理员角色关联模型
 * 对应表：sys_admin_role
 *
 * @property int $id ID
 * @property int $admin_id 管理员ID
 * @property int $role_id 角色ID
 * @property int|null $create_by 创建人ID
 * @property int|null $create_time 创建时间（毫秒时间戳）
 */
class SysAdminRoleModel extends BaseModel
{
    use HasFactory;
    // Laravel 基本配置
    protected $table = 'sys_admin_role';
    protected $primaryKey = 'id';

    // 批量赋值白名单
    protected $fillable = [
        'admin_id', 'role_id'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 关联到管理员
     */
    public function admin()
    {
        return $this->belongsTo(SysAdminModel::class, 'admin_id', 'id');
    }

    /**
     * 关联到角色
     */
    public function role()
    {
        return $this->belongsTo(SysRoleModel::class, 'role_id', 'id');
    }

    /**
     * 创建者
     */
    public function creator()
    {
        return $this->belongsTo(SysAdminModel::class, 'create_by', 'id');
    }
}
