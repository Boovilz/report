<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Seeder: RoleSeeder
 *
 * สร้างบทบาท (role) มาตรฐานของระบบทั้งหมดตาม App\Enums\UserRole ลงตาราง roles
 * ของแพ็กเกจ spatie/laravel-permission ต้องรันก่อน UserSeeder เสมอ เนื่องจากการกำหนด
 * บทบาทให้ผู้ใช้งานจำเป็นต้องมี role ที่มีอยู่จริงในฐานข้อมูลก่อน
 */
class RoleSeeder extends Seeder
{
    /**
     * รันคำสั่ง seed ข้อมูลบทบาท
     */
    public function run(): void
    {
        foreach (UserRole::values() as $roleName) {
            Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }
    }
}
