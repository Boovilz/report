<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;

/**
 * Policy: SchoolPolicy
 *
 * กำหนดกฎการเข้าถึง/แก้ไขข้อมูลโรงเรียน (master data)
 * เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถเพิ่ม/แก้ไข/ลบข้อมูลโรงเรียนได้
 * ผู้ใช้งานทุกบทบาทสามารถดูรายการโรงเรียนได้ (ใช้ตอนเลือกโรงเรียนสังกัด)
 */
class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, School $school): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    public function update(User $user, School $school): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    public function delete(User $user, School $school): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    public function restore(User $user, School $school): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    public function forceDelete(User $user, School $school): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }
}
