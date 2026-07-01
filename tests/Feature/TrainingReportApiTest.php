<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TrainingReportStatus;
use App\Enums\UserRole;
use App\Models\TrainingReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feature Test: TrainingReportApiTest
 *
 * ทดสอบ REST API ของรายงานผลการอบรม (routes/api.php) ครอบคลุมการยืนยันตัวตนผ่าน
 * Laravel Sanctum, การตรวจสอบสิทธิ์ผ่าน Laravel Policy และ Form Request Validation
 */
class TrainingReportApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (UserRole::cases() as $role) {
            Role::query()->firstOrCreate(['name' => $role->value, 'guard_name' => 'web']);
        }
    }

    private function teacher(): User
    {
        $teacher = User::factory()->create();
        $teacher->assignRole(UserRole::Teacher->value);

        return $teacher;
    }

    private function reviewer(): User
    {
        $reviewer = User::factory()->create();
        $reviewer->assignRole(UserRole::Reviewer->value);

        return $reviewer;
    }

    public function test_guest_cannot_access_training_reports(): void
    {
        $this->getJson('/api/v1/training-reports')->assertUnauthorized();
    }

    public function test_teacher_can_create_a_training_report(): void
    {
        $teacher = $this->teacher();

        $response = $this->actingAs($teacher, 'sanctum')->postJson('/api/v1/training-reports', [
            'course_title' => 'หลักสูตรการจัดการเรียนรู้เชิงรุก',
            'organizer' => 'สำนักงานเขตพื้นที่การศึกษา',
            'training_type' => 'onsite',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'total_hours' => 12,
            'objectives' => 'เพื่อพัฒนาทักษะการจัดการเรียนรู้เชิงรุกให้กับครูผู้สอน',
            'content_summary' => 'เนื้อหาเกี่ยวกับเทคนิคการจัดการเรียนรู้เชิงรุกในห้องเรียน',
            'knowledge_gained' => 'ความรู้เรื่องเทคนิคการสอนแบบ Active Learning',
            'application_plan' => 'นำไปปรับใช้ในการจัดการเรียนการสอนวิชาที่รับผิดชอบ',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', TrainingReportStatus::Draft->value);
        $this->assertDatabaseHas('training_reports', [
            'user_id' => $teacher->id,
            'course_title' => 'หลักสูตรการจัดการเรียนรู้เชิงรุก',
        ]);
    }

    public function test_teacher_cannot_view_another_teachers_report(): void
    {
        $owner = $this->teacher();
        $otherTeacher = $this->teacher();
        $report = TrainingReport::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($otherTeacher, 'sanctum')
            ->getJson("/api/v1/training-reports/{$report->id}")
            ->assertForbidden();
    }

    public function test_teacher_cannot_edit_a_submitted_report(): void
    {
        $teacher = $this->teacher();
        $report = TrainingReport::factory()->submitted()->create(['user_id' => $teacher->id]);

        // TrainingReportPolicy@update ปฏิเสธการแก้ไขตั้งแต่ระดับ Form Request::authorize()
        // เนื่องจากรายงานที่อยู่ในสถานะ "รอตรวจสอบ" ไม่ใช่สถานะที่แก้ไขได้ (isEditable() === false)
        $this->actingAs($teacher, 'sanctum')
            ->putJson("/api/v1/training-reports/{$report->id}", ['course_title' => 'ชื่อใหม่'])
            ->assertForbidden();
    }

    public function test_reviewer_can_approve_a_submitted_report(): void
    {
        $teacher = $this->teacher();
        $reviewer = $this->reviewer();
        $report = TrainingReport::factory()->submitted()->create(['user_id' => $teacher->id]);

        $response = $this->actingAs($reviewer, 'sanctum')
            ->postJson("/api/v1/training-reports/{$report->id}/approve");

        $response->assertOk();
        $response->assertJsonPath('data.status', TrainingReportStatus::Approved->value);
    }

    public function test_reviewer_rejecting_without_reason_fails_validation(): void
    {
        $teacher = $this->teacher();
        $reviewer = $this->reviewer();
        $report = TrainingReport::factory()->submitted()->create(['user_id' => $teacher->id]);

        $this->actingAs($reviewer, 'sanctum')
            ->postJson("/api/v1/training-reports/{$report->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rejection_reason');
    }

    public function test_teacher_cannot_approve_reports(): void
    {
        $teacher = $this->teacher();
        $otherTeacher = $this->teacher();
        $report = TrainingReport::factory()->submitted()->create(['user_id' => $otherTeacher->id]);

        $this->actingAs($teacher, 'sanctum')
            ->postJson("/api/v1/training-reports/{$report->id}/approve")
            ->assertForbidden();
    }
}
