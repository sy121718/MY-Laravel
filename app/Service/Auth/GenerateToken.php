<?php
declare(strict_types=1);

namespace App\Service\Auth;

use App\Models\Admin\SysAdminModel;

/**
 * 生成 JWT Token
 */
class GenerateToken
{
    public function handle(SysAdminModel $admin): array
    {
        $token = auth('admin')->fromUser($admin);

        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int)(auth('admin')->factory()->getTTL() * 60),
        ];
    }
}
