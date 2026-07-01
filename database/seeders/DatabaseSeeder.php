<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder: DatabaseSeeder
 *
 * จุดเริ่มต้นการ seed ข้อมูลทั้งหมดของระบบ กำหนดลำดับการรันอย่างชัดเจนเนื่องจากแต่ละ
 * Seeder มีความสัมพันธ์ต่อกัน (บทบาท -> โรงเรียน -> ผู้ใช้งาน -> รายงานผลการอบรม)
 */
class DatabaseSeeder extends Seeder
{
    /**
     * รันคำสั่ง seed ข้อมูลเริ่มต้นทั้งหมดของระบบตามลำดับที่ถูกต้อง
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SchoolSeeder::class,
            UserSeeder::class,
            TrainingReportSeeder::class,
        ]);
    }
}
