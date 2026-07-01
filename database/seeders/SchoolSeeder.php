<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\School;
use Illuminate\Database\Seeder;

/**
 * Seeder: SchoolSeeder
 *
 * สร้างข้อมูลโรงเรียนตัวอย่างจำนวนหนึ่งลงฐานข้อมูล เพื่อใช้ประกอบการทดสอบและสาธิตระบบ
 */
class SchoolSeeder extends Seeder
{
    /**
     * รันคำสั่ง seed ข้อมูลโรงเรียนตัวอย่าง
     */
    public function run(): void
    {
        School::factory()->count(10)->create();
    }
}
