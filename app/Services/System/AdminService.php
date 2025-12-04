<?php
namespace App\Services\System;

use App\Models\System\SysAdminModel;
use App\Models\System\SysAdminRoleModel;
use App\Models\System\SysAdminSessionsModel;
use App\Models\System\SysAdminSocialModel;
use App\Models\System\SysDepartmentModel;
use App\Models\System\SysUserPositionModel;
use App\Models\System\SysMenusModel;
use App\Models\Woocommerce\Site\AdminSiteModel;
use App\Services\Ops\LogService;
use App\Services\Auth\JwtAuthService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Services\Auth\AuthValidationService;

/**
 * 管理员服务类
 * 按照三层架构规范实现：业务逻辑、数据组装、事务处理
 */
class AdminService
{
    public function __construct(
        protected LogService $logService,
        protected SysAdminModel $adminModel,
        protected SysAdminSessionsModel $sessionsModel,
        protected SysAdminRoleModel $adminRoleModel,
        protected SysAdminSocialModel $adminSocialModel,
        protected SysUserPositionModel $userPositionModel,
        protected SysDepartmentModel $deptModel,
        protected AdminSiteModel $adminSiteModel,
        protected RoleService $roleService,
        protected PositionService $positionService,
        protected DepartmentService $departmentService,
        protected JwtAuthService $jwtAuthService,
        protected SessionService $sessionService,
        protected AuthValidationService $authService,
    ) {}

    /**
     * 登录验证
     * @param array $data 登录数据
     * @return mixed
     */
    public function login(array $data)
    {
        try {
            // 检查是否为社交登录
            $isSocialLogin = $data['is_social_login'] ?? false;
            if ($isSocialLogin) {
                // 社交登录验证
                return $this->socialLogin($data);
            } else {
                // 普通登录验证
                return $this->normalLogin($data);
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 普通登录验证
     * @param array $data 登录数据
     * @return mixed
     */
    private function normalLogin(array $data)
    {
        $userAgent = request()->userAgent();
        $loginIp = request()->ip();
        $username = $data['username'];
        // 查询用户
        $admin = $this->adminModel
            ->where('username', $username)
            ->select('id', 'username', 'password', 'status', 'login_failure_count','avatar')
            ->first();

        // 用户不存在
        if (!$admin) {
            $this->logService->recordLoginLog([
                'user_id' => null,
                'username' => $username,
                'status' => 0,  // 0=失败
                'msg' => '用户名不存在'
            ]);
            paramError('用户名或密码错误');
        }

        // 验证密码
        if (!password_verify($data['password'], $admin->password)) {
            $this->increaseFailureCount($admin->id);
            $this->logService->recordLoginLog([
                'user_id' => $admin->id,
                'username' => $admin->username,
                'status' => 0,  // 0=失败
                'msg' => '密码错误'
            ]);
            paramError('密码错误');
        }

        // 检查账号状态
        if ($admin->status != 1) {
            $statusMsg = $admin->status == 2 ? '账号已被禁用' : '账号已被封禁';
            $this->logService->recordLoginLog([
                'user_id' => $admin->id,
                'username' => $admin->username,
                'status' => 0,  // 0=失败
                'msg' => $statusMsg
            ]);
            paramError($statusMsg);
        }

        // 检查登录失败次数
        if ($admin->login_failure_count >= 9) {
            $admin->update(['status' => 3]);
            $this->logService->recordLoginLog([
                'user_id' => $admin->id,
                'username' => $admin->username,
                'status' => 0,  // 0=失败
                'msg' => '登录失败次数过多，账号已被封禁'
            ]);
            paramError('登录失败次数过多，账号已被封禁');
        }

        // 查询当前用户的活跃会话
        $currentTime = time() * 1000; // 当前毫秒时间戳
        $existingSessions = $this->sessionsModel
            ->where('admin_id', $admin->id)
            ->where('status', 1)
            ->where('expires_at', '>', $currentTime)
            ->get();



        // 单点登录：踢掉其他Session
        $kickedCount = $this->kickOtherUserSessions($admin->id);


        // 生成JWT Token
        $tokenData = $this->jwtAuthService->generateToken($admin);


        // 创建新会话
        $sessionData = $this->sessionService->createSession($admin->id, $tokenData['token']);



        // 登录时更新管理员信息，跳过模型事件（避免触发update_by填充）
        $admin->updateQuietly([
            'last_login_ip' => $loginIp,
            'last_login_time' => time() * 1000, // 使用毫秒时间戳
            'login_failure_count' => 0
        ]);

        // 记录登录日志（成功）
        $this->logService->recordLoginLog([
            'user_id' => $admin->id,
            'username' => $admin->username,
            'status' => 1,  // 1=成功
            'msg' => '登录成功',
            'session_id' => $sessionData['id'] ?? null
        ]);

        return [
            'admin' => $admin,
            'token' => $tokenData
        ];
    }

    /**
     * 社交登录验证
     * @param array $data 登录数据
     * @return mixed
     */
    private function socialLogin(array $data)
    {
        // 这里需要根据具体的社交登录提供商来验证
        // 暂时返回一个示例实现
        $admin = $this->adminModel->where('username', $data['username'])->first();

        if (!$admin) {
            paramError('用户不存在');
        }

        // 检查账号状态
        if ($admin->status != 1) {
            $statusMsg = $admin->status == 2 ? '账号已被禁用' : '账号已被封禁';
            paramError($statusMsg);
        }

        // 单点登录：踢掉其他Session
        $this->kickOtherUserSessions($admin->id);

        // 生成JWT Token并创建会话记录
        $tokenData = $this->jwtAuthService->generateToken($admin);
        $this->sessionService->createSession($admin->id, $tokenData['token']);

        // 社交登录时更新管理员信息，跳过模型事件（避免触发update_by填充）
        $admin->updateQuietly([
            'last_login_ip' => request()->ip(),
            'last_login_time' => time() * 1000, // 使用毫秒时间戳
            'login_failure_count' => 0
        ]);

        return $admin;
    }

    /**
     * 退出登录
     * @return bool
     */
    public function logout(): bool
    {
        try {
            $adminId = auth('admin')->id();
            $admin = auth('admin')->user();

            if ($adminId) {
                // 删除会话记录
                $this->sessionsModel
                    ->where('admin_id', $adminId)
                    ->where('status', 1)
                    ->delete();

                // 记录登出日志
                $this->logService->recordLoginLog([
                    'user_id' => $adminId,
                    'username' => $admin ? $admin->username : '',
                    'status' => 1,  // 1=成功
                    'msg' => '退出登录'
                ]);
            }

            // 将 JWT Token 加入黑名单
            auth('admin')->logout();

            return true;
        } catch (\Exception $e) {
            \Log::error('登出失败', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \Exception('退出登录失败：' . $e->getMessage());
        }
    }

    /**
     * 创建管理员
     * @param array $data 创建数据
     * @return mixed
     */
    public function create(array $data)
    {
        // 检查当前用户是否在线
        if (!$this->authService->isUserOnline()) {
            paramError('用户未登录或会话已过期');
        }

        // 检查是否为超级管理员
        if (!$this->authService->isSuperAdmin()) {
            paramError('需要超级管理员权限');
        }

        DB::beginTransaction();
        try {
            // 检查用户名唯一性
            if (!$this->adminModel->isFieldUnique(['username' => $data['username']])) {
                paramError('用户名已存在');
            }
            // 检查邮箱唯一性（如果提供）
            if (!empty($data['email']) && !$this->adminModel->isFieldUnique(['email' => $data['email']])) {
                paramError('邮箱已存在');
            }
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);

            $admin = $this->adminModel->create($data);



            DB::commit();
            return $admin;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 删除管理员（级联删除所有关联数据）
     * @param array $data 删除数据
     * @return bool
     */
    public function delete(array $data): bool
    {
        // 检查当前用户是否在线
        if (!auth('admin')->check()) {
            paramError('用户未登录或会话已过期');
        }
        // 检查是否为超级管理员
        if (!auth('admin')->user()->is_admin) {
            paramError('需要超级管理员权限');
        }
        $adminId = $data['id'] ?? paramError('管理员ID不能为空');
        $admin = $this->adminModel->find($adminId) ?? paramError('管理员不存在');
        if ($admin->is_admin == 1) {
            paramError('不能删除超级管理员');
        }
        DB::beginTransaction();
        try {
            //  删除管理员角色关
            $this->adminRoleModel->where('admin_id', $adminId)->delete();
            // 删除管理员会话记录
            $this->sessionsModel->where('admin_id', $adminId)->delete();
            //  删除管理员第三方登录关联
            $this->adminSocialModel->where('admin_id', $adminId)->delete();
            //  删除管理员网站权限关联
            $this->adminSiteModel->where('admin_id', $adminId)->delete();
            //  删除管理员岗位关联
            $this->userPositionModel->where('user_id', $adminId)->delete();
            //  最后删除管理员主记录
            $result = $admin->delete();
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 更新管理员
     * @param array $data 更新数据
     * @return mixed
     */
    public function update(array $data)
    {
        DB::beginTransaction();
        try {
            $adminId = $data['id'];
            $admin = $this->adminModel->find($adminId);
            $admin ?: paramError('管理员不存在');
            // 检查邮箱唯一性
            if (!empty($data['email'])) {
                !$this->adminModel->isFieldUnique(['email' => $data['email']], $adminId)
                    && paramError('邮箱已存在');
            }
            $admin->update($data);

            DB::commit();
            return $admin;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 查看个人信息
     * @return array
     */
    public function getProfile(): array
    {
        $adminId = currentUser('id');
        $admin = $this->adminModel
            ->with(['roles'])
            ->find($adminId);
        
        return $admin?->toArray() ?? [];
    }

    /**
     * 修改个人信息
     * @param array $data 个人信息数据
     * @return array
     */
    public function updateProfile(array $data): array
    {
        $adminId = currentUser('id');
        $admin = $this->adminModel->find($adminId);
        if (!$admin) {
            paramError('管理员不存在');
        }
        $admin->update($data);

        return $admin->toArray();
    }

    /**
     * 修改密码
     * @param array $data 密码数据
     * @param string $token JWT Token
     * @return bool
     */
    public function changePassword(array $data): bool
    {
        try {
            $adminId = currentUser('id');
            $admin = $this->adminModel->find($adminId) ?: paramError('管理员不存在');
            password_verify($data['old_password'], $admin['password']) ?: paramError('旧密码错误');
            $admin->update(['password' => password_hash($data['new_password'], PASSWORD_DEFAULT)]);

            return true;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 重置密码
     * @param array $data 重置密码数据
     * @return bool
     */
    public function resetPassword(array $data): bool
    {
        try {
            // 检查当前用户是否在线
            if (!$this->authService->isUserOnline()) {
                paramError('用户未登录或会话已过期');
            }

            // 检查是否为超级管理员
            if (!$this->authService->isSuperAdmin()) {
                paramError('需要超级管理员权限');
            }

            $targetAdminId = $data['admin_id'];
            $targetAdmin = $this->adminModel->find($targetAdminId) ?: paramError('目标管理员不存在');

            $targetAdmin->update([
                'password' => password_hash($data['new_password'], PASSWORD_DEFAULT),
                'login_failure_count' => 0
            ]);

            return true;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 管理员列表（分页，排除超管）
     * @param array $data ['page', 'limit', 'username', 'status', 'email']
     * @return mixed
     */
    public function getList(array $data)
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;
            $whereConditions = $this->adminModel->parseWhere($data);
            // 强制排除超管
            $whereConditions[] = ['is_admin', '=', 0];
            $orderConditions = $this->adminModel->parseOrder($data);
            // 提取搜索关键词
            $searchKeyword = $data['search'] ?? null;

            $result = $this->adminModel
                ->with([
                    'roles',
                    'socialAccounts',
                    'activeSessions'
                ])
                ->where($whereConditions)
                ->when($searchKeyword, function($query) use ($searchKeyword) {
                    $query->whereMultiLike($searchKeyword);
                })
                ->orderBy($orderConditions['field'] ?? 'id', $orderConditions['direction'] ?? 'desc')
                ->paginate($limit, ['*'], 'page', $page);


            return $result;

        } catch (\Exception $e) {

            throw $e;
        }
    }

    /**
     * 查看全部管理员（仅id+名字，用于下拉选择，不分页）
     * @return mixed
     */
    public function getAllAdmins()
    {
        try {
            // 管理员选项列表启用长时间缓存4小时
            $list = $this->adminModel
                ->remember(14400)  // 缓存4小时
                ->select(['id', 'username', 'nickname','email'])
                ->where('status', 1)
                ->orderBy('id', 'asc')
                ->get();
            return $list;

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 分配角色（代理到RoleService）
     * @param array $data ['admin_id', 'role_ids']
     * @return mixed
     */
    public function assignAdminRoles(array $data)
    {
        return $this->roleService->assignRolesToAdmin($data);
    }

    /**
     * 封禁管理员
     * @param array $data 封禁数据
     * @return mixed
     */
    public function banAdmin(array $data)
    {
        // 检查当前用户是否在线
        if (!$this->authService->isUserOnline()) {
            paramError('用户未登录或会话已过期');
        }

        // 检查是否为超级管理员
        if (!$this->authService->isSuperAdmin()) {
            paramError('需要超级管理员权限');
        }

        $adminId = $data['admin_id'];
        $admin = $this->adminModel->find($adminId);
        $admin ?: paramError('管理员不存在');

        ($admin->is_admin != 1) ?: paramError('不能封禁超级管理员');

        $admin->update(['status' => 3]);

        return $admin;
    }

    /**
     * 解封管理员
     * @param array $data 解封数据
     * @return mixed
     */
    public function unbanAdmin(array $data)
    {
        $adminId = $data['admin_id'];
        $admin = $this->adminModel->find($adminId);
        $admin ?: paramError('管理员不存在');

        $admin->update(['status' => 1, 'login_failure_count' => 0]);

        return $admin;
    }

    /**
     * 强制下线管理员
     * @param array $data 下线数据
     * @return bool
     */
    public function forceLogout(array $data): bool
    {
        try {
            // 检查当前用户是否在线
            if (!$this->authService->isUserOnline()) {
                paramError('用户未登录或会话已过期');
            }

            // 检查是否为超级管理员
            if (!$this->authService->isSuperAdmin()) {
                paramError('需要超级管理员权限');
            }

            $adminId = $data['admin_id'];
            $this->adminModel->find($adminId) ?: paramError('管理员不存在');

            // 强制下线指定用户
            $this->authService->forceLogoutUser($adminId);

            return true;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * 重置登录失败次数
     * @param array $data 重置数据
     * @return mixed
     */
    public function resetFailureCount(array $data)
    {
        try {
            $adminId = $data['admin_id'];
            $admin = $this->adminModel->find($adminId) ?: paramError('管理员不存在');

            $admin->update(['login_failure_count' => 0, 'status' => 1]);

            return $admin;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    // ==================== 私有辅助方法 ====================

    /**
     * 踢掉该用户同设备类型的其他Session（单点登录）
     * 允许不同设备类型同时登录（如：PC + 手机）
     */
    private function kickOtherUserSessions(int $userId): int
    {
        try {
            // 获取当前设备类型
            $userAgent = request()->userAgent();
            $deviceType = $this->getDeviceType($userAgent);

            // 查询要踢掉的会话
            $sessionsToKick = $this->sessionsModel
                ->where('admin_id', $userId)
                ->where('device_type', $deviceType)
                ->where('status', 1)
                ->get();




            // 直接删除其他会话（物理删除，登录历史已记录在 sys_login_log）
            $kickedCount = $this->sessionsModel
                ->where('admin_id', $userId)
                ->where('device_type', $deviceType)
                ->where('status', 1)
                ->delete();

            // 验证踢掉会话后的结果
            $remainingSessions = $this->sessionsModel
                ->where('admin_id', $userId)
                ->where('device_type', $deviceType)
                ->where('status', 1)
                ->get();


            return $kickedCount;

        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * 根据User-Agent判断设备类型
     */
    private function getDeviceType(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);

        if (strpos($userAgent, 'mobile') !== false ||
            strpos($userAgent, 'android') !== false ||
            strpos($userAgent, 'iphone') !== false) {
            return 'mobile';
        }

        if (strpos($userAgent, 'tablet') !== false ||
            strpos($userAgent, 'ipad') !== false) {
            return 'tablet';
        }

        return 'desktop';
    }

    /**
     * 强制下线管理员的私有方法
     * @param int $adminId
     */
    private function forceLogoutAdmin(int $adminId): void
    {
        // 使用Laravel批量更新
        $this->sessionsModel->where('id', $adminId)
            ->where('status', 1)
            ->update(['status' => 0]);
    }



    /**
     * 增加登录失败次数
     * @param int $adminId
     */
    private function increaseFailureCount(int $adminId): void
    {
        $admin = $this->adminModel->find($adminId);
        if ($admin) {
            $admin->increment('login_failure_count');
        }
    }

    // ==================== 管理员分配方法 ====================

    /**
     * 分配管理员部门（代理到DepartmentService）
     * @param array $data ['admin_id', 'dept_id']
     * @return mixed
     */
    public function assignDepartment(array $data)
    {
        return $this->departmentService->assignDepartmentToAdmin($data);
    }

    /**
     * 分配管理员岗位（代理到PositionService）
     * @param array $data ['admin_id', 'position_ids', 'main_position_id']
     * @return mixed
     */
    public function assignPositions(array $data)
    {
        return $this->positionService->assignPositionsToAdmin($data);
    }

    /**
     * 移除管理员岗位（代理到PositionService）
     * @param array $data ['admin_id', 'position_id']
     * @return mixed
     */
    public function removePosition(array $data)
    {
        return $this->positionService->removePositionFromAdmin($data);
    }

    /**
     * 移除管理员角色（代理到RoleService）
     * @param array $data ['admin_id', 'role_id']
     * @return mixed
     */
    public function removeRole(array $data)
    {
        return $this->roleService->removeRoleFromAdmin($data);
    }

    /**
     * 移除管理员部门关联（代理到DepartmentService）
     * @param array $data ['admin_id']
     * @return mixed
     */
    public function removeDepartment(array $data)
    {
        return $this->departmentService->removeDepartmentFromAdmin($data);
    }

    /**
     * 获取管理员的完整信息（包含部门、岗位、角色、社交登录）
     * @param int $adminId 管理员ID
     * @return mixed
     */
    public function getAdminFullInfo(int $adminId)
    {
        try {
            // with预加载在最前面
            $admin = $this->adminModel
                ->with([ 'roles', 'department',  'positions','socialAccounts' ])
                ->find($adminId);

            if (!$admin) {
                paramError('管理员不存在');
            }

            return $admin;

        } catch (\Exception $e) {
            throw $e;
        }
    }


    /**
     * 绑定管理员第三方登录账号（代理到SocialLoginProvidersService）
     * @param array $data ['admin_id', 'provider_code', 'open_id', 'union_id', 'access_token', 'refresh_token', 'expires_in']
     * @return array
     */
    public function bindSocialAccount(array $data): array
    {
        return $this->socialService->bindAdminSocialAccount($data);
    }

    /**
     * 解绑管理员第三方登录账号（代理到SocialLoginProvidersService）
     * @param array $data ['admin_id', 'provider_code']
     * @return array
     */
    public function unbindSocialAccount(array $data): array
    {
        return $this->socialService->unbindAdminSocialAccount($data);
    }

    /**
     * 获取管理员已绑定的第三方账号列表（代理到SocialLoginProvidersService）
     * @param array $data ['admin_id']
     * @return array
     */
    public function getSocialAccounts(array $data): array
    {
        return $this->socialService->getAdminSocialAccounts($data);
    }

    /**
     * 获取可用的社交登录提供商列表（代理到SocialLoginProvidersService）
     * @param array $data ['admin_id'] (可选，用于显示绑定状态)
     * @return array
     */
    public function getAvailableSocialProviders(array $data = []): array
    {
        return $this->socialService->getAvailableProviders($data);
    }



    /**
     * 获取管理员的菜单树
     * @param array $data 请求参数
     * @return array 树状结构的菜单数据
     * @throws \Exception
     */
    public function menu(): array
    {
        try {
            //  获取当前登录的管理员ID
            $adminId = auth('admin')->id();
            if (!$adminId) {
                throw new \Exception('未登录或登录已过期', 401);
            }
            //  查询管理员基本信息
            $admin = $this->adminModel->find($adminId);
            if (!$admin) {
                throw new \Exception('管理员不存在', 403);
            }
            //  根据管理员类型查询菜单
            if ($admin->is_admin == 1) {
                // 超级管理员：返回所有启用的菜单（只包含目录和菜单，不包含按钮等）
                $menus = SysMenusModel::where('status', 1)
                    ->whereIn('type', [1, 2])  // 1=目录, 2=菜单
                    ->select([
                        'id',
                        'parent_id',
                        'menu_name',
                        'title',
                        'path',
                        'component',
                        'icon',
                        'type',
                        'sort_order',
                        'status',
                        'is_hidden'
                    ])
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->toArray();
            } else {
                // 普通管理员：查询角色菜单 + 公共菜单
                // 1. 获取角色菜单（包含直接分配和部门继承的角色）
                $roleMenus = DB::table('sys_menus')
                    ->join('sys_role_menu', 'sys_menus.id', '=', 'sys_role_menu.menu_id')
                    ->join('sys_role', 'sys_role_menu.role_id', '=', 'sys_role.id')
                    ->where(function($query) use ($adminId, $admin) {
                        // 条件1：直接分配的角色
                        $query->whereExists(function($subQuery) use ($adminId) {
                            $subQuery->select(DB::raw(1))
                                ->from('sys_admin_role')
                                ->whereColumn('sys_admin_role.role_id', 'sys_role.id')
                                ->where('sys_admin_role.admin_id', $adminId);
                        });
                        // 条件2：部门角色（如果有部门）
                        if ($admin->dept_id) {
                            $query->orWhereExists(function($subQuery) use ($admin) {
                                $subQuery->select(DB::raw(1))
                                    ->from('sys_dept_role')
                                    ->whereColumn('sys_dept_role.role_id', 'sys_role.id')
                                    ->where('sys_dept_role.dept_id', $admin->dept_id);
                            });
                        }
                    })
                    ->where('sys_menus.status', 1)
                    ->whereIn('sys_menus.type', [1, 2])
                    ->where('sys_role.status', 1)
                    ->select([
                        'sys_menus.id',
                        'sys_menus.parent_id',
                        'sys_menus.menu_name',
                        'sys_menus.title',
                        'sys_menus.path',
                        'sys_menus.component',
                        'sys_menus.icon',
                        'sys_menus.type',
                        'sys_menus.sort_order',
                        'sys_menus.status',
                        'sys_menus.is_hidden'
                    ])
                    ->distinct()
                    ->get()
                    ->map(fn($item) => (array)$item)
                    ->toArray();

                // 2. 获取公共菜单（所有登录用户可见）
                $publicMenus = SysMenusModel::where('status', 1)
                    ->where('is_public', 1)
                    ->whereIn('type', [1, 2])
                    ->select([
                        'id',
                        'parent_id',
                        'menu_name',
                        'title',
                        'path',
                        'component',
                        'icon',
                        'type',
                        'sort_order',
                        'status',
                        'is_hidden'
                    ])
                    ->get()
                    ->toArray();

                // 3. 合并并去重（按id去重）
                $menusById = [];
                foreach (array_merge($roleMenus, $publicMenus) as $menu) {
                    $menusById[$menu['id']] = $menu;
                }

                // 4. 排序
                $menus = array_values($menusById);
                usort($menus, function($a, $b) {
                    if ($a['sort_order'] == $b['sort_order']) {
                        return $a['id'] <=> $b['id'];
                    }
                    return $a['sort_order'] <=> $b['sort_order'];
                });
            }

            // 4. 如果没有菜单数据，返回空数组
            if (empty($menus)) {
                return [];
            }

            // 5. 使用BaseModel的buildTree方法构建树状结构
            $menuTree = $admin->buildTree($menus, null, 'parent_id');

            return $menuTree;

        } catch (\Exception $e) {
            \Log::error('获取管理员菜单失败', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

}
