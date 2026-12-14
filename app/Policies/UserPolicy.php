<?php

namespace App\Policies;

use App\Models\User;

/**
 * Chỉ admin quản lý người dùng. Không tự xóa chính mình (tránh mất quyền admin cuối cùng).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $user->is($model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
