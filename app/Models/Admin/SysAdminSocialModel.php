<?php

namespace App\Models\System;

use App\Models\Admin\SysAdminModel;
use App\Models\BaseModel;

class SysAdminSocialModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'sys_admin_social';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $dateFormat = 'U';
    // 敏感字段隐藏
    protected $hidden = ['access_token', 'refresh_token'];

    // 查询白名单字段
    protected $whereableFields = ['admin_id', 'provider_code', 'open_id', 'union_id', 'bind_time', 'last_login_time', 'status'];
    protected $orderableFields = ['id', 'admin_id', 'provider_code', 'bind_time', 'last_login_time', 'status'];


    // Session配置
    protected $sessionUserKey = 'admin_id';

    /**
     * 继承BaseModel后自动获得：
     * - 智能缓存管理（查询缓存、自动清理）
     * - 字段自动填充（create_time、update_time、create_by、update_by）
     * - 时间戳格式化（xxx_format字段）
     * - 字典映射（直接替代原字段值，无对应值时保持原值）
     * - 查询条件解析（parseWhere、parseOrder）
     * - 字段唯一性校验（isFieldUnique）
     * - 精细化缓存工具（setCacheData、getCacheData等）
     * - 字典选项获取（getDictOptions）
     */

    // ==================== 关联关系定义 ====================

    /**
     *  必须定义：管理员第三方登录属于一个管理员（多对一）
     */
    public function admin()
    {
        return $this->belongsTo(SysAdminModel::class, 'admin_id', 'id');
    }

    /**
     *  必须定义：管理员第三方登录关联一个社交登录提供商（多对一）
     * 注意：SocialLoginProvidersModel 模型不存在，暂时注释此关联
     */
    // public function socialProvider()
    // {
    //     return $this->belongsTo('App\Models\Asset\SocialLoginProvidersModel', 'provider_code', 'provider_code')
    //         ->select(['provider_code', 'provider_name', 'is_enabled']);
    // }
}

