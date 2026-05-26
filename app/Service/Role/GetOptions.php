<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleModel;

class GetOptions
{
    public function __construct(
        protected SysRoleModel $roleModel
    ) {}

    public function handle(array $data = []): array
    {
        $roles = $this->roleModel
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->select('id', 'role_name', 'role_code')
            ->get();

        $options = [];
        foreach ($roles as $role) {
            $options[] = [
                'value' => $role->id,
                'label' => $role->role_name,
                'code' => $role->role_code
            ];
        }

        return $options;
    }
}
