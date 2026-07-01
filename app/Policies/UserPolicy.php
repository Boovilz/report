<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Policy: UserPolicy
 *
 * กำหนดกฎการเข้าถึง/แก้ไขข้อมูลผู้ใช้งานระบบ
 * เฉพาะผู้ดูแลระบบเท่านั้นที่จัดการบัญชีผู้ใช้อื่นได้ ส่วนผู้ใช้ทั่วไปแก้ไขได้เฉพาะข้อมูลตนเอง
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin->value) || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin->value) || $user->id === $model->id;
    }

    public function delete(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin->value) && $user->id !== $model->id;
    }

    public function restore(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    public function forceDelete(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Admin->value) && $user->id !== $model->id;
    }
}
