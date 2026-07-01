<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\TrainingReport;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder: TrainingReportSeeder
 *
 * สร้างรายงานผลการอบรมตัวอย่างให้ครูแต่ละคน ครอบคลุมทุกสถานะ (ร่าง, รอตรวจสอบ, อนุมัติแล้ว)
 * เพื่อให้เห็นการทำงานของ Approval Workflow และหน้าตารางในแผงควบคุมผู้ดูแลระบบได้ครบถ้วน
 * ต้องรันหลัง UserSeeder เสมอ เนื่องจากต้องอ้างอิงผู้ใช้งานที่มีบทบาทครูอยู่แล้ว
 */
class TrainingReportSeeder extends Seeder
{
    /**
     * รันคำสั่ง seed ข้อมูลรายงานผลการอบรมตัวอย่าง
     */
    public function run(): void
    {
        $teachers = User::role(UserRole::Teacher->value)->get();
        $reviewer = User::role(UserRole::Reviewer->value)->first();

        foreach ($teachers as $teacher) {
            TrainingReport::factory()->create([
                'user_id' => $teacher->id,
                'school_id' => $teacher->school_id,
            ]);

            TrainingReport::factory()->aiGenerated()->submitted()->create([
                'user_id' => $teacher->id,
                'school_id' => $teacher->school_id,
            ]);

            TrainingReport::factory()->aiGenerated()->approved()->create([
                'user_id' => $teacher->id,
                'school_id' => $teacher->school_id,
                'reviewed_by' => $reviewer?->id,
            ]);
        }
    }
}
