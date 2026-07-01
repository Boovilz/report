<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder: UserSeeder
 *
 * สร้างบัญชีผู้ใช้งานตัวอย่างครบทั้ง 3 บทบาท (ผู้ดูแลระบบ, ผู้ตรวจสอบ, ครู)
 * เพื่อให้สามารถเข้าสู่ระบบทดสอบการทำงานของแต่ละบทบาทได้ทันทีหลัง seed ข้อมูล
 * ต้องรันหลัง RoleSeeder และ SchoolSeeder เสมอ
 */
class UserSeeder extends Seeder
{
    /**
     * รันคำสั่ง seed ข้อมูลผู้ใช้งานตัวอย่าง
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // ผู้ดูแลระบบ: เข้าถึงและจัดการข้อมูลได้ทั้งหมดผ่านแผงควบคุม /admin
        $admin = User::query()->create([
            'name' => 'ผู้ดูแลระบบ',
            'email' => 'admin@example.com',
            'password' => $defaultPassword,
            'employee_id' => 'ADMIN-0001',
            'position' => 'ผู้ดูแลระบบ',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole(UserRole::Admin->value);

        // ผู้ตรวจสอบ/ผู้บริหารสถานศึกษา: ตรวจสอบและอนุมัติรายงานผลการอบรมผ่านแผงควบคุม /admin
        $reviewer = User::query()->create([
            'name' => 'ผู้อำนวยการโรงเรียนตัวอย่าง',
            'email' => 'reviewer@example.com',
            'password' => $defaultPassword,
            'employee_id' => 'REVIEWER-0001',
            'position' => 'ผู้อำนวยการสถานศึกษา',
            'school_id' => School::query()->inRandomOrder()->value('id'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $reviewer->assignRole(UserRole::Reviewer->value);

        // ครูผู้ใช้งานทั่วไป: สร้าง/ส่งรายงานผลการอบรมผ่าน REST API
        User::factory()
            ->count(8)
            ->create()
            ->each(fn (User $teacher) => $teacher->assignRole(UserRole::Teacher->value));

        // ครูตัวอย่างที่มีข้อมูลล็อกอินคงที่ สำหรับสาธิต/ทดสอบผ่าน API
        $demoTeacher = User::query()->create([
            'name' => 'ครูสมชาย ใจดี',
            'email' => 'teacher@example.com',
            'password' => $defaultPassword,
            'employee_id' => 'TEACHER-0001',
            'position' => 'ครูชำนาญการ',
            'academic_standing' => 'ชำนาญการ',
            'school_id' => School::query()->inRandomOrder()->value('id'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $demoTeacher->assignRole(UserRole::Teacher->value);
    }
}
