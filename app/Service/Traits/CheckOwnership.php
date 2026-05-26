<?php
declare(strict_types=1);

namespace App\Service\Traits;

/**
 * 所有权检查 Trait
 *
 * 用于检查当前用户是否有权访问或修改资源
 */
trait CheckOwnership
{
    /**
     * 检查当前用户是否拥有资源
     *
     * @param object $resource 资源对象
     * @param string $ownerField 拥有者字段名，默认 create_by
     * @return void
     */
    protected function checkOwnership(object $resource, string $ownerField = 'create_by'): void
    {
        $isSuperAdmin = currentUser('is_admin') == 1;

        if (!$isSuperAdmin) {
            $ownerId = $resource->{$ownerField} ?? null;
            $currentUserId = currentUser('id');

            if ($ownerId && $ownerId != $currentUserId) {
                paramError('无权访问此资源', 403);
            }
        }
    }

    /**
     * 检查当前用户是否为超级管理员
     *
     * @return bool
     */
    protected function isSuperAdmin(): bool
    {
        return currentUser('is_admin') == 1;
    }

    /**
     * 检查当前用户是否为资源所有者或超级管理员
     *
     * @param object $resource 资源对象
     * @param string $ownerField 拥有者字段名，默认 create_by
     * @return bool
     */
    protected function isOwnerOrSuperAdmin(object $resource, string $ownerField = 'create_by'): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $ownerId = $resource->{$ownerField} ?? null;
        $currentUserId = currentUser('id');

        return $ownerId == $currentUserId;
    }
}
