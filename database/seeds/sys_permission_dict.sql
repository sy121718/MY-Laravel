-- ================================
-- 权限字典表数据 - 根据路由文件自动生成
-- 生成时间: 2025-09-30
-- 说明: 
--   1. 时间戳使用秒级时间戳 (UNIX_TIMESTAMP())
--   2. API路径格式: /api/{路由前缀}/{子模块}/{方法}
--   3. controller_method 格式: ClassName::class, 'methodName'
--   4. create_by 全部为 1，status 全部为 1，rate_limit 全部为 0
--   5. 权限标识格式: 功能模块:方法
-- ================================

SET NAMES utf8mb4;

-- 获取当前时间戳（秒）
SET @now = UNIX_TIMESTAMP();
SET @admin_id = 1;

-- ================================
-- 一级模块 (parent_id = 0)
-- ================================

-- 1. 系统管理模块
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('系统管理', 'system', 0, '/api/System', 'GET', 'System\\*', 0, 0, '系统管理模块', 1, @admin_id, @now);
SET @system_id = LAST_INSERT_ID();

-- 2. 通知模块
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('通知管理', 'notify', 0, '/api/notify', 'GET', 'Notify\\*', 0, 0, '通知管理模块', 1, @admin_id, @now);
SET @notify_id = LAST_INSERT_ID();

-- 3. 运维模块
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('运维管理', 'ops', 0, '/api/ops', 'GET', 'Ops\\*', 0, 0, '运维管理模块', 1, @admin_id, @now);
SET @ops_id = LAST_INSERT_ID();

-- 4. 订单模块
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('订单管理', 'orders', 0, '/api/orders', 'GET', 'Orders\\*', 0, 0, '订单管理模块', 1, @admin_id, @now);
SET @orders_id = LAST_INSERT_ID();

-- 5. 产品模块
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('产品管理', 'products', 0, '/api/products', 'GET', 'Products\\*', 0, 0, '产品管理模块', 1, @admin_id, @now);
SET @products_id = LAST_INSERT_ID();

-- ================================
-- 系统管理模块 - 二级分组
-- ================================

-- 配置管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('系统配置', 'system:config', @system_id, '/api/System/config', 'GET', 'Config', 0, 0, '系统配置管理', 1, @admin_id, @now);
SET @config_id = LAST_INSERT_ID();

-- 部门管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('部门管理', 'system:department', @system_id, '/api/System/department', 'GET', 'Department', 0, 0, '部门管理', 1, @admin_id, @now);
SET @department_id = LAST_INSERT_ID();

-- 管理员管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('管理员管理', 'system:manage', @system_id, '/api/System/manage', 'GET', 'Manage', 0, 0, '管理员管理', 1, @admin_id, @now);
SET @manage_id = LAST_INSERT_ID();

-- 岗位管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('岗位管理', 'system:position', @system_id, '/api/System/position', 'GET', 'Position', 0, 0, '岗位管理', 1, @admin_id, @now);
SET @position_id = LAST_INSERT_ID();

-- 角色管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('角色管理', 'system:role', @system_id, '/api/System/role', 'GET', 'Role', 0, 0, '角色管理', 1, @admin_id, @now);
SET @role_id = LAST_INSERT_ID();

-- 菜单管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('菜单管理', 'system:menu', @system_id, '/api/System/menu', 'GET', 'Menu', 0, 0, '菜单管理', 1, @admin_id, @now);
SET @menu_id = LAST_INSERT_ID();

-- 权限管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('权限管理', 'system:permission', @system_id, '/api/System/permission', 'GET', 'Permission', 0, 0, '权限管理', 1, @admin_id, @now);
SET @permission_id = LAST_INSERT_ID();

-- 会话管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('会话管理', 'system:session', @system_id, '/api/System/session', 'GET', 'Session', 0, 0, '会话管理', 1, @admin_id, @now);
SET @session_id = LAST_INSERT_ID();

-- ================================
-- 系统配置 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('配置列表', 'config:index', @config_id, '/api/System/config/', 'GET', 'Config::index', 0, 0, '查看配置列表', 1, @admin_id, @now),
('配置详情', 'config:show', @config_id, '/api/System/config/{id}', 'GET', 'Config::show', 0, 0, '查看配置详情', 1, @admin_id, @now),
('创建配置', 'config:create', @config_id, '/api/System/config/create', 'POST', 'Config::create', 0, 0, '创建配置项', 1, @admin_id, @now),
('更新配置', 'config:update', @config_id, '/api/System/config/update', 'POST', 'Config::update', 0, 0, '更新配置项', 1, @admin_id, @now),
('删除配置', 'config:delete', @config_id, '/api/System/config/delete', 'POST', 'Config::delete', 0, 0, '删除配置项', 1, @admin_id, @now),
('按组查询', 'config:getByGroup', @config_id, '/api/System/config/group/{groupName}', 'GET', 'Config::getByGroup', 0, 0, '按分组查询配置', 1, @admin_id, @now),
('刷新配置', 'config:refresh', @config_id, '/api/System/config/refresh', 'POST', 'Config::refresh', 0, 0, '刷新配置缓存', 1, @admin_id, @now);

-- ================================
-- 部门管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('部门列表', 'department:index', @department_id, '/api/System/department/', 'GET', 'Department::index', 0, 0, '查看部门列表', 1, @admin_id, @now),
('部门树形', 'department:getTreeList', @department_id, '/api/System/department/tree', 'GET', 'Department::getTreeList', 0, 0, '查看部门树形结构', 1, @admin_id, @now),
('部门详情', 'department:show', @department_id, '/api/System/department/{id}', 'GET', 'Department::show', 0, 0, '查看部门详情', 1, @admin_id, @now),
('创建部门', 'department:create', @department_id, '/api/System/department/create', 'POST', 'Department::create', 0, 0, '创建部门', 1, @admin_id, @now),
('更新部门', 'department:update', @department_id, '/api/System/department/update', 'POST', 'Department::update', 0, 0, '更新部门', 1, @admin_id, @now),
('删除部门', 'department:delete', @department_id, '/api/System/department/delete', 'POST', 'Department::delete', 0, 0, '删除部门', 1, @admin_id, @now),
('批量删除部门', 'department:batchDelete', @department_id, '/api/System/department/batch-delete', 'POST', 'Department::batchDelete', 0, 0, '批量删除部门', 1, @admin_id, @now),
('部门选项', 'department:getOptions', @department_id, '/api/System/department/options', 'GET', 'Department::getOptions', 0, 0, '获取部门选项列表', 1, @admin_id, @now);

-- ================================
-- 管理员管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('管理员登录', 'manage:login', @manage_id, '/api/System/manage/login', 'POST', 'Manage::login', 1, 0, '管理员登录（公开接口）', 1, @admin_id, @now),
('获取验证码', 'manage:captcha', @manage_id, '/api/System/manage/captcha', 'GET', 'Manage::captcha', 1, 0, '获取验证码（公开接口）', 1, @admin_id, @now),
('管理员列表', 'manage:index', @manage_id, '/api/System/manage/', 'GET', 'Manage::index', 0, 0, '查看管理员列表', 1, @admin_id, @now),
('管理员详情', 'manage:show', @manage_id, '/api/System/manage/{id}', 'GET', 'Manage::show', 0, 0, '查看管理员详情', 1, @admin_id, @now),
('创建管理员', 'manage:create', @manage_id, '/api/System/manage/create', 'POST', 'Manage::create', 0, 0, '创建管理员', 1, @admin_id, @now),
('更新管理员', 'manage:update', @manage_id, '/api/System/manage/update', 'POST', 'Manage::update', 0, 0, '更新管理员信息', 1, @admin_id, @now),
('删除管理员', 'manage:delete', @manage_id, '/api/System/manage/delete', 'POST', 'Manage::delete', 0, 0, '删除管理员', 1, @admin_id, @now),
('管理员登出', 'manage:logout', @manage_id, '/api/System/manage/logout', 'POST', 'Manage::logout', 0, 0, '管理员登出', 1, @admin_id, @now),
('获取个人信息', 'manage:getProfile', @manage_id, '/api/System/manage/profile', 'GET', 'Manage::getProfile', 0, 0, '获取个人信息', 1, @admin_id, @now),
('更新个人信息', 'manage:updateProfile', @manage_id, '/api/System/manage/profile', 'POST', 'Manage::updateProfile', 0, 0, '更新个人信息', 1, @admin_id, @now),
('修改密码', 'manage:changePassword', @manage_id, '/api/System/manage/change-password', 'POST', 'Manage::changePassword', 0, 0, '修改密码', 1, @admin_id, @now),
('重置密码', 'manage:resetPassword', @manage_id, '/api/System/manage/reset-password', 'POST', 'Manage::resetPassword', 0, 0, '重置密码', 1, @admin_id, @now),
('封禁管理员', 'manage:banAdmin', @manage_id, '/api/System/manage/ban', 'POST', 'Manage::banAdmin', 0, 0, '封禁管理员', 1, @admin_id, @now),
('解封管理员', 'manage:unbanAdmin', @manage_id, '/api/System/manage/unban', 'POST', 'Manage::unbanAdmin', 0, 0, '解封管理员', 1, @admin_id, @now),
('强制登出', 'manage:forceLogout', @manage_id, '/api/System/manage/force-logout', 'POST', 'Manage::forceLogout', 0, 0, '强制用户登出', 1, @admin_id, @now),
('授予权限', 'manage:grantPermission', @manage_id, '/api/System/manage/grant-permission', 'POST', 'Manage::grantPermission', 0, 0, '授予权限', 1, @admin_id, @now),
('撤销权限', 'manage:revokePermission', @manage_id, '/api/System/manage/revoke-permission', 'POST', 'Manage::revokePermission', 0, 0, '撤销权限', 1, @admin_id, @now),
('查看权限', 'manage:getPermissions', @manage_id, '/api/System/manage/permissions/{staff_id}', 'GET', 'Manage::getPermissions', 0, 0, '查看用户权限', 1, @admin_id, @now),
('配置邮箱', 'manage:emailConfig', @manage_id, '/api/System/manage/email-config', 'POST', 'Manage::emailConfig', 0, 0, '配置邮箱', 1, @admin_id, @now),
('编辑邮箱', 'manage:emailEdit', @manage_id, '/api/System/manage/email-edit', 'POST', 'Manage::emailEdit', 0, 0, '编辑邮箱', 1, @admin_id, @now),
('删除邮箱', 'manage:emailDelete', @manage_id, '/api/System/manage/email-delete', 'GET', 'Manage::emailDelete', 0, 0, '删除邮箱', 1, @admin_id, @now);

-- ================================
-- 岗位管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('岗位列表', 'position:getList', @position_id, '/api/System/position/list', 'GET', 'Position::getList', 0, 0, '获取岗位树状列表', 1, @admin_id, @now),
('岗位详情', 'position:show', @position_id, '/api/System/position/{id}', 'GET', 'Position::show', 0, 0, '查看岗位详情', 1, @admin_id, @now),
('岗位信息', 'position:getInfo', @position_id, '/api/System/position/info', 'POST', 'Position::getInfo', 0, 0, '获取岗位信息', 1, @admin_id, @now),
('创建岗位', 'position:create', @position_id, '/api/System/position/create', 'POST', 'Position::create', 0, 0, '创建岗位', 1, @admin_id, @now),
('更新岗位', 'position:update', @position_id, '/api/System/position/update', 'POST', 'Position::update', 0, 0, '更新岗位', 1, @admin_id, @now),
('批量删除岗位', 'position:batchDelete', @position_id, '/api/System/position/batch-delete', 'POST', 'Position::batchDelete', 0, 0, '批量删除岗位', 1, @admin_id, @now),
('岗位选项', 'position:getOptions', @position_id, '/api/System/position/options', 'GET', 'Position::getOptions', 0, 0, '获取岗位选项列表', 1, @admin_id, @now),
('部门岗位', 'position:getPositionsByDept', @position_id, '/api/System/position/by-dept', 'POST', 'Position::getPositionsByDept', 0, 0, '根据部门获取岗位', 1, @admin_id, @now),
('分配岗位', 'position:assignPositionsToAdmin', @position_id, '/api/System/position/assign-to-admin', 'POST', 'Position::assignPositionsToAdmin', 0, 0, '分配岗位给管理员', 1, @admin_id, @now),
('移除岗位', 'position:removePositionFromAdmin', @position_id, '/api/System/position/remove-from-admin', 'POST', 'Position::removePositionFromAdmin', 0, 0, '从管理员移除岗位', 1, @admin_id, @now);

-- ================================
-- 角色管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('角色列表', 'role:index', @role_id, '/api/System/role/', 'GET', 'Role::index', 0, 0, '查看角色列表', 1, @admin_id, @now),
('全部角色', 'role:getList', @role_id, '/api/System/role/list', 'GET', 'Role::getList', 0, 0, '获取全部角色', 1, @admin_id, @now),
('角色详情', 'role:show', @role_id, '/api/System/role/{id}', 'GET', 'Role::show', 0, 0, '查看角色详情', 1, @admin_id, @now),
('角色信息', 'role:getInfo', @role_id, '/api/System/role/info', 'POST', 'Role::getInfo', 0, 0, '获取角色信息', 1, @admin_id, @now),
('创建角色', 'role:create', @role_id, '/api/System/role/create', 'POST', 'Role::create', 0, 0, '创建角色', 1, @admin_id, @now),
('更新角色', 'role:update', @role_id, '/api/System/role/update', 'POST', 'Role::update', 0, 0, '更新角色', 1, @admin_id, @now),
('批量删除角色', 'role:batchDelete', @role_id, '/api/System/role/batch-delete', 'POST', 'Role::batchDelete', 0, 0, '批量删除角色', 1, @admin_id, @now),
('移除菜单', 'role:removeMenu', @role_id, '/api/System/role/remove-menu', 'POST', 'Role::removeMenu', 0, 0, '从角色移除菜单', 1, @admin_id, @now),
('角色选项', 'role:getOptions', @role_id, '/api/System/role/options', 'GET', 'Role::getOptions', 0, 0, '获取角色选项列表', 1, @admin_id, @now),
('分配角色', 'role:assignRolesToAdmin', @role_id, '/api/System/role/assign-to-admin', 'POST', 'Role::assignRolesToAdmin', 0, 0, '分配角色给管理员', 1, @admin_id, @now),
('移除角色', 'role:removeRoleFromAdmin', @role_id, '/api/System/role/remove-from-admin', 'POST', 'Role::removeRoleFromAdmin', 0, 0, '从管理员移除角色', 1, @admin_id, @now);

-- ================================
-- 菜单管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('菜单树形', 'menu:getTreeList', @menu_id, '/api/System/menu/tree', 'GET', 'Menu::getTreeList', 0, 0, '查看菜单树形结构', 1, @admin_id, @now),
('菜单详情', 'menu:show', @menu_id, '/api/System/menu/{id}', 'GET', 'Menu::show', 0, 0, '查看菜单详情', 1, @admin_id, @now),
('创建菜单', 'menu:create', @menu_id, '/api/System/menu/create', 'POST', 'Menu::create', 0, 0, '创建菜单', 1, @admin_id, @now),
('更新菜单', 'menu:update', @menu_id, '/api/System/menu/update', 'POST', 'Menu::update', 0, 0, '更新菜单', 1, @admin_id, @now),
('批量删除菜单', 'menu:batchDelete', @menu_id, '/api/System/menu/batch-delete', 'POST', 'Menu::batchDelete', 0, 0, '批量删除菜单', 1, @admin_id, @now),
('移除权限', 'menu:removePermission', @menu_id, '/api/System/menu/remove-permission', 'POST', 'Menu::removePermission', 0, 0, '从菜单移除权限', 1, @admin_id, @now);

-- ================================
-- 权限管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('权限数据', 'permission:getTreeList', @permission_id, '/api/System/permission/tree', 'GET', 'Permission::getTreeList', 0, 0, '查看权限树形结构', 1, @admin_id, @now),
('权限详情', 'permission:show', @permission_id, '/api/System/permission/{id}', 'GET', 'Permission::show', 0, 0, '查看权限详情', 1, @admin_id, @now),
('权限信息', 'permission:getInfo', @permission_id, '/api/System/permission/info', 'POST', 'Permission::getInfo', 0, 0, '获取权限信息', 1, @admin_id, @now),
('创建权限', 'permission:create', @permission_id, '/api/System/permission/create', 'POST', 'Permission::create', 0, 0, '创建权限', 1, @admin_id, @now),
('更新权限', 'permission:update', @permission_id, '/api/System/permission/update', 'POST', 'Permission::update', 0, 0, '更新权限', 1, @admin_id, @now),
('批量创建权限', 'permission:batchCreate', @permission_id, '/api/System/permission/batch-create', 'POST', 'Permission::batchCreate', 0, 0, '批量创建权限', 1, @admin_id, @now),
('批量更新权限', 'permission:batchUpdate', @permission_id, '/api/System/permission/batch-update', 'POST', 'Permission::batchUpdate', 0, 0, '批量更新权限', 1, @admin_id, @now),
('批量删除权限', 'permission:batchDelete', @permission_id, '/api/System/permission/batch-delete', 'POST', 'Permission::batchDelete', 0, 0, '批量删除权限', 1, @admin_id, @now),
('权限选项', 'permission:getOptions', @permission_id, '/api/System/permission/options', 'GET', 'Permission::getOptions', 0, 0, '获取权限选项列表', 1, @admin_id, @now);

-- ================================
-- 会话管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('会话列表', 'session:getList', @session_id, '/api/System/session/list', 'GET', 'Session::getList', 0, 0, '获取会话简单列表', 1, @admin_id, @now),
('会话详情', 'session:show', @session_id, '/api/System/session/{id}', 'GET', 'Session::show', 0, 0, '查看会话详情', 1, @admin_id, @now),
('会话信息', 'session:getInfo', @session_id, '/api/System/session/info', 'POST', 'Session::getInfo', 0, 0, '获取会话信息', 1, @admin_id, @now),
('创建会话', 'session:create', @session_id, '/api/System/session/create', 'POST', 'Session::create', 0, 0, '创建会话', 1, @admin_id, @now),
('更新会话', 'session:update', @session_id, '/api/System/session/update', 'POST', 'Session::update', 0, 0, '更新会话', 1, @admin_id, @now),
('批量删除会话', 'session:batchDelete', @session_id, '/api/System/session/batch-delete', 'POST', 'Session::batchDelete', 0, 0, '批量删除会话', 1, @admin_id, @now),
('踢出会话', 'session:kickOut', @session_id, '/api/System/session/kick-out', 'POST', 'Session::kickOut', 0, 0, '踢出在线用户', 1, @admin_id, @now),
('批量踢出', 'session:batchKickOut', @session_id, '/api/System/session/batch-kick-out', 'POST', 'Session::batchKickOut', 0, 0, '批量踢出在线用户', 1, @admin_id, @now),
('当前会话', 'session:getCurrentSession', @session_id, '/api/System/session/current', 'GET', 'Session::getCurrentSession', 0, 0, '获取当前会话信息', 1, @admin_id, @now),
('我的会话', 'session:getMySessions', @session_id, '/api/System/session/my-sessions', 'GET', 'Session::getMySessions', 0, 0, '获取我的所有会话', 1, @admin_id, @now),
('刷新会话', 'session:refresh', @session_id, '/api/System/session/refresh', 'POST', 'Session::refresh', 0, 0, '刷新会话', 1, @admin_id, @now);

-- ================================
-- 通知模块 - 二级分组
-- ================================

-- 邮件管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('邮件管理', 'notify:email', @notify_id, '/api/notify/email', 'GET', 'Email', 0, 0, '邮件管理', 1, @admin_id, @now);
SET @email_id = LAST_INSERT_ID();

-- 通知管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('通知管理', 'notify:notice', @notify_id, '/api/notify/notice', 'GET', 'Notice', 0, 0, '通知公告管理', 1, @admin_id, @now);
SET @notice_id = LAST_INSERT_ID();

-- ================================
-- 邮件管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('邮件列表', 'email:index', @email_id, '/api/notify/email/', 'GET', 'Email::index', 0, 0, '查看邮件列表', 1, @admin_id, @now),
('邮件详情', 'email:show', @email_id, '/api/notify/email/{id}', 'GET', 'Email::show', 0, 0, '查看邮件详情', 1, @admin_id, @now),
('发送邮件', 'email:send', @email_id, '/api/notify/email/send', 'POST', 'Email::send', 0, 0, '发送邮件', 1, @admin_id, @now),
('创建模板', 'email:createTemplate', @email_id, '/api/notify/email/template/create', 'POST', 'Email::createTemplate', 0, 0, '创建邮件模板', 1, @admin_id, @now),
('更新模板', 'email:updateTemplate', @email_id, '/api/notify/email/template/update', 'POST', 'Email::updateTemplate', 0, 0, '更新邮件模板', 1, @admin_id, @now),
('删除模板', 'email:deleteTemplate', @email_id, '/api/notify/email/template/delete', 'POST', 'Email::deleteTemplate', 0, 0, '删除邮件模板', 1, @admin_id, @now),
('模板列表', 'email:getTemplateList', @email_id, '/api/notify/email/template/list', 'GET', 'Email::getTemplateList', 0, 0, '获取邮件模板列表', 1, @admin_id, @now),
('获取配置', 'email:getConfig', @email_id, '/api/notify/email/config', 'GET', 'Email::getConfig', 0, 0, '获取邮件配置', 1, @admin_id, @now),
('更新配置', 'email:updateConfig', @email_id, '/api/notify/email/config/update', 'POST', 'Email::updateConfig', 0, 0, '更新邮件配置', 1, @admin_id, @now),
('测试连接', 'email:testConnection', @email_id, '/api/notify/email/test', 'POST', 'Email::testConnection', 0, 0, '测试邮件连接', 1, @admin_id, @now);

-- ================================
-- 通知管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('通知列表', 'notice:index', @notice_id, '/api/notify/notice/', 'GET', 'Notice::index', 0, 0, '查看通知列表', 1, @admin_id, @now),
('通知详情', 'notice:show', @notice_id, '/api/notify/notice/{id}', 'GET', 'Notice::show', 0, 0, '查看通知详情', 1, @admin_id, @now),
('创建通知', 'notice:create', @notice_id, '/api/notify/notice/create', 'POST', 'Notice::create', 0, 0, '创建通知', 1, @admin_id, @now),
('更新通知', 'notice:update', @notice_id, '/api/notify/notice/update', 'POST', 'Notice::update', 0, 0, '更新通知', 1, @admin_id, @now),
('删除通知', 'notice:delete', @notice_id, '/api/notify/notice/delete', 'POST', 'Notice::delete', 0, 0, '删除通知', 1, @admin_id, @now),
('批量删除通知', 'notice:batchDelete', @notice_id, '/api/notify/notice/batch-delete', 'POST', 'Notice::batchDelete', 0, 0, '批量删除通知', 1, @admin_id, @now),
('我的通知', 'notice:getMyNotices', @notice_id, '/api/notify/notice/my', 'GET', 'Notice::getMyNotices', 0, 0, '获取我的通知', 1, @admin_id, @now),
('标记已读', 'notice:markAsRead', @notice_id, '/api/notify/notice/read', 'POST', 'Notice::markAsRead', 0, 0, '标记通知为已读', 1, @admin_id, @now),
('全部已读', 'notice:markAllAsRead', @notice_id, '/api/notify/notice/read-all', 'POST', 'Notice::markAllAsRead', 0, 0, '标记全部已读', 1, @admin_id, @now),
('未读数量', 'notice:getUnreadCount', @notice_id, '/api/notify/notice/unread-count', 'GET', 'Notice::getUnreadCount', 0, 0, '获取未读通知数量', 1, @admin_id, @now),
('发布通知', 'notice:publish', @notice_id, '/api/notify/notice/publish', 'POST', 'Notice::publish', 0, 0, '发布通知', 1, @admin_id, @now),
('取消发布', 'notice:unpublish', @notice_id, '/api/notify/notice/unpublish', 'POST', 'Notice::unpublish', 0, 0, '取消发布通知', 1, @admin_id, @now);

-- ================================
-- 运维模块 - 二级分组
-- ================================

-- 日志管理
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('日志管理', 'ops:log', @ops_id, '/api/ops/log', 'GET', 'Log', 0, 0, '日志管理', 1, @admin_id, @now);
SET @log_id = LAST_INSERT_ID();


-- ================================
-- 日志管理 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('登录日志', 'log:getLoginLogList', @log_id, '/api/ops/log/login', 'GET', 'Log::getLoginLogList', 0, 0, '查看登录日志', 1, @admin_id, @now),
('登录尝试日志', 'log:getLoginAttemptLogList', @log_id, '/api/ops/log/login-attempt', 'GET', 'Log::getLoginAttemptLogList', 0, 0, '查看登录尝试日志', 1, @admin_id, @now),
('操作日志', 'log:getOperationLogList', @log_id, '/api/ops/log/operation', 'GET', 'Log::getOperationLogList', 0, 0, '查看操作日志', 1, @admin_id, @now),
('敏感操作日志', 'log:getSensitiveLogList', @log_id, '/api/ops/log/sensitive', 'GET', 'Log::getSensitiveLogList', 0, 0, '查看敏感操作日志', 1, @admin_id, @now),
('密码重置日志', 'log:getPasswordResetLogList', @log_id, '/api/ops/log/password-reset', 'GET', 'Log::getPasswordResetLogList', 0, 0, '查看密码重置日志', 1, @admin_id, @now),
('用户安全日志', 'log:getUserSecurityLogList', @log_id, '/api/ops/log/user-security', 'GET', 'Log::getUserSecurityLogList', 0, 0, '查看用户安全日志', 1, @admin_id, @now),
('日志统计', 'log:getLogStatistics', @log_id, '/api/ops/log/statistics', 'GET', 'Log::getLogStatistics', 0, 0, '查看日志统计', 1, @admin_id, @now),
('日志清理', 'log:cleanExpiredLogs', @log_id, '/api/ops/log/clean', 'POST', 'Log::cleanExpiredLogs', 0, 0, '清理过期日志', 1, @admin_id, @now);


-- ================================
-- 订单模块 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('订单列表', 'orders:index', @orders_id, '/api/orders/', 'GET', 'Orders::index', 0, 0, '查看订单列表', 1, @admin_id, @now),
('创建订单', 'orders:create', @orders_id, '/api/orders/', 'POST', 'Orders::create', 0, 0, '创建订单', 1, @admin_id, @now),
('订单详情', 'orders:show', @orders_id, '/api/orders/{id}', 'GET', 'Orders::show', 0, 0, '查看订单详情', 1, @admin_id, @now),
('更新状态', 'orders:updateStatus', @orders_id, '/api/orders/{id}/status', 'PUT', 'Orders::updateStatus', 0, 0, '更新订单状态', 1, @admin_id, @now),
('取消订单', 'orders:cancel', @orders_id, '/api/orders/{id}', 'DELETE', 'Orders::cancel', 0, 0, '取消订单', 1, @admin_id, @now);

-- ================================
-- 产品模块 - 具体权限
-- ================================
INSERT INTO `sys_permission_dict` (`perm_name`, `perm_code`, `parent_id`, `api_path`, `http_method`, `controller_method`, `is_public`, `rate_limit`, `remark`, `status`, `create_by`, `create_time`) VALUES
('产品列表', 'products:index', @products_id, '/api/products/', 'GET', 'Products::index', 0, 0, '查看产品列表', 1, @admin_id, @now),
('创建产品', 'products:create', @products_id, '/api/products/', 'POST', 'Products::create', 0, 0, '创建产品', 1, @admin_id, @now),
('产品详情', 'products:show', @products_id, '/api/products/{id}', 'GET', 'Products::show', 0, 0, '查看产品详情', 1, @admin_id, @now),
('更新产品', 'products:update', @products_id, '/api/products/{id}', 'PUT', 'Products::update', 0, 0, '更新产品信息', 1, @admin_id, @now),
('删除产品', 'products:delete', @products_id, '/api/products/{id}', 'DELETE', 'Products::delete', 0, 0, '删除产品', 1, @admin_id, @now),
('产品分类', 'products:categories', @products_id, '/api/products/categories/list', 'GET', 'Products::categories', 0, 0, '获取产品分类列表', 1, @admin_id, @now),
('搜索产品', 'products:search', @products_id, '/api/products/search/{keyword}', 'GET', 'Products::search', 0, 0, '搜索产品', 1, @admin_id, @now);

-- ================================
-- 完成提示
-- ================================
SELECT '权限字典表数据导入完成！' AS message, COUNT(*) AS total_records FROM sys_permission_dict;