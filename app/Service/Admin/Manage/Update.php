<?php
declare(strict_types=1);

namespace App\Service\Admin\Manage;

use App\Models\Admin\SysAdminModel;
use App\Service\Admin\Manage\Dto\UpdateAdminDto;
use App\Service\Role\AssignRoles;
use App\Service\Log\RecordOperation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * 更新管理员信息
 *
 * 负责更新管理员的个人信息，包括：
 * - 基本信息（用户名、邮箱、手机号等）
 * - 密码更新（可选）
 * - 角色重新分配
 */
class Update
{
    public function __construct(
        protected SysAdminModel $adminModel,
        protected AssignRoles $assignRolesAction
    ) {}

    /**
     * 更新管理员信息
     *
     * @param UpdateAdminDto $dto 管理员数据传输对象
     * @return array 返回更新后的管理员信息
     */
    public function handle(UpdateAdminDto $dto): array
    {
        $admin = $this->adminModel->find($dto->id);
        !$admin && paramError('管理员不存在');

        // 添加所有权验证
        $currentUserId = currentUser('id');
        $isSuperAdmin = currentUser('is_admin') == 1;

        if (!$isSuperAdmin && $currentUserId != $dto->id) {
            paramError('无权修改其他管理员信息', 403);
        }

        // 敏感字段验证
        if (!$isSuperAdmin && isset($dto->isAdmin)) {
            paramError('无权修改管理员类型', 403);
        }

        // 注意：由于 UpdateProfileDto 已移除 status 字段，这里主要防止通过其他方式传入
        // 如果 DTO 中仍有 status 字段，需要额外验证

        $this->validateUniqueFields($dto, $admin);

        $oldData = $admin->toArray();
        $data = $this->prepareData($dto);

        DB::beginTransaction();
        try {
            $admin->update($data);

            $dto->shouldUpdateRoles() &&
                $this->assignRolesAction->handle($dto->id, $dto->roleIds);

            // 记录操作日志
            RecordOperation::success(
                '更新管理员信息',
                ['id' => $dto->id, 'old_data' => $oldData],
                ['id' => $dto->id]
            );

            DB::commit();

            // 返回前端字段格式
            return UpdateAdminDto::dbToFront($admin->fresh()->toArray());
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 验证唯一字段
     *
     * @param UpdateAdminDto $dto
     * @param SysAdminModel $admin
     * @return void
     */
    private function validateUniqueFields(UpdateAdminDto $dto, SysAdminModel $admin): void
    {
        // 分别验证每个唯一性字段，以便提供准确的错误消息
        if ($dto->username !== null && $dto->username !== $admin->username) {
            !$this->adminModel->isFieldUnique(['username' => $dto->username], $dto->id)
                && paramError('用户名已被占用');
        }

        if ($dto->email !== null && $dto->email !== $admin->email) {
            !$this->adminModel->isFieldUnique(['email' => $dto->email], $dto->id)
                && paramError('邮箱已被占用');
        }
    }

    /**
     * 准备更新数据
     *
     * @param UpdateAdminDto $dto
     * @return array
     */
    private function prepareData(UpdateAdminDto $dto): array
    {
        $dbData = $dto->toDbArrayFiltered();
        unset($dbData['id'], $dbData['role_ids']); // 移除非数据库字段

        // 注意：mobile -> phone 映射已在 DTO $fields 中定义，无需手动处理

        // 移除密码字段（后面单独处理）
        unset($dbData['password']);

        // 密码加密
        if ($dto->shouldUpdatePassword()) {
            $dbData['password'] = Hash::make($dto->password);
        }

        $dbData['update_by'] = currentUser('id') ?? 1;

        return $dbData;
    }
}