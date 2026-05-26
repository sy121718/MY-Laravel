<?php

declare(strict_types=1);

namespace App\Service\Admin\Auth;

use App\Models\Admin\SysAdminSessionsModel;

class Logout
{
    public function __construct(
        protected SysAdminSessionsModel $sessionsModel,
    ) {}

    public function handle(): void
    {
        $adminId = currentUser('id');

        $this->sessionsModel
            ->where('admin_id', $adminId)
            ->where('status', 1)
            ->update(['status' => 0]);

        try {
            auth('admin')->logout();
        } catch (\Throwable) {
        }
    }
}
