<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Service\Admin\Manage\Dto\CreateAdminDto;
use App\Service\Role\AssignRoles;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * 创建管理员
 *
 * 负责创建新的管理员账号，包括：
 * - 用户名密码验证
 * - 密码加密
 * - 角色分配
 */
class Create
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected AssignRoles $assignRolesAction
    ) {}

    /**
     * 创建管理员账号
     *
     * @param CreateAdminDto $dto 管理员数据传输对象
     * @return array 返回创建的管理员ID
     */
    public function handle(CreateAdminDto $dto): array
    {
        empty($dto->username) && paramError('用户名不能为空');
        empty($dto->password) && paramError('密码不能为空');

        // 使用 isFieldUnique 统一验证唯一性
        !$this->adminModel->isFieldUnique(['username' => $dto->username])
            && paramError('用户名已存在');

        $data = $this->prepareData($dto);

        $admin = null;
        DB::beginTransaction();
        try {
            $admin = $this->adminModel->create($data);

            $dto->hasRoles() &&
                $this->assignRolesAction->handle($admin->id, $dto->roleIds);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        // 记录操作日志
        RecordOperation::success(
            '创建管理员',
            ['username' => $dto->username, 'nickname' => $dto->nickname, 'role_ids' => $dto->roleIds],
            ['id' => $admin->id]
        );

        return ['id' => $admin->id];
    }

    /**
     * 准备创建数据
     *
     * @param CreateAdminDto $dto
     * @return array
     */
    private function prepareData(CreateAdminDto $dto): array
    {
        $dbData = $dto->toDbArray();
        unset($dbData['role_ids']); // 移除非数据库字段

        // 注意：mobile -> phone 映射已在 DTO $fields 中定义，无需手动处理

        $dbData['password'] = Hash::make($dto->password);

        $createBy = currentUser('id') ?? 1;
        $dbData['create_by'] = $createBy;
        $dbData['update_by'] = $createBy;

        return $dbData;
    }
}