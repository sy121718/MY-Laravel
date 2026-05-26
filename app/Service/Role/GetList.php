<?php
declare(strict_types=1);

namespace App\Service\Role;

use App\Models\Role\SysRoleModel;

class GetList
{
    public function __construct(
        protected SysRoleModel $roleModel
    ) {}

    public function handle(array $data = [])
    {
        $search = $data['search'] ?? null;

        return $this->roleModel
            ->with(['creator', 'updater'])
            ->filter($data)
            ->when($search, fn($q) => $q->whereAny($this->roleModel->getSearchableFields(), 'like', "%{$search}%"))
            ->sort($data)
            ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
    }
}
