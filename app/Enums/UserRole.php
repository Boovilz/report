<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Enum: UserRole
 *
 * รายการบทบาท (role) มาตรฐานของระบบ ใช้เป็นค่าคงที่อ้างอิงชื่อ role ที่จัดเก็บจริง
 * ผ่านแพ็กเกจ spatie/laravel-permission (ตาราง roles) เพื่อป้องกันการพิมพ์ชื่อ role
 * ผิดพลาดกระจัดกระจายอยู่ทั่วโค้ด (magic string)
 *
 * - Admin   : ผู้ดูแลระบบ เข้าถึงและจัดการข้อมูลได้ทั้งหมด
 * - Reviewer: เจ้าหน้าที่/ผู้บริหารสถานศึกษา ตรวจสอบและอนุมัติรายงาน
 * - Teacher : ครูผู้ใช้งานทั่วไป สร้างและส่งรายงานผลการอบรมของตนเอง
 */
enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Reviewer = 'reviewer';
    case Teacher = 'teacher';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'ผู้ดูแลระบบ',
            self::Reviewer => 'ผู้ตรวจสอบ/ผู้บริหาร',
            self::Teacher => 'ครูผู้ใช้งาน',
        };
    }

    /**
     * คืนค่ารายการบทบาททั้งหมดในระบบเป็น array ของชื่อ (string)
     * ใช้ตอน seed ข้อมูลบทบาทเริ่มต้นลงฐานข้อมูล
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }
}
