<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AiGenerationStatus;
use App\Enums\TrainingReportStatus;
use App\Enums\UserRole;
use App\Models\TrainingReport;
use App\Models\User;
use App\Services\TrainingReport\TrainingReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feature Test: TrainingReportServiceTest
 *
 * ทดสอบกฎทางธุรกิจหลักของ App\Services\TrainingReport\TrainingReportService
 * ครอบคลุมวงจรชีวิตของรายงานผลการอบรมตั้งแต่สร้าง ส่งตรวจสอบ อนุมัติ/ตีกลับ
 * และการป้องกันการแก้ไข/อนุมัติซ้ำในสถานะที่ไม่ถูกต้อง
 */
class TrainingReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private TrainingReportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->firstOrCreate(['name' => UserRole::Teacher->value, 'guard_name' => 'web']);
        Role::query()->firstOrCreate(['name' => UserRole::Reviewer->value, 'guard_name' => 'web']);

        $this->service = app(TrainingReportService::class);
    }

    public function test_create_sets_draft_status_and_owner(): void
    {
        $teacher = User::factory()->create();

        $report = $this->service->create($teacher, [
            'course_title' => 'หลักสูตรทดสอบ',
            'organizer' => 'หน่วยงานทดสอบ',
            'training_type' => 'onsite',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'total_hours' => 6,
            'objectives' => 'วัตถุประสงค์ทดสอบสำหรับการเขียนหน่วยทดสอบ',
            'content_summary' => 'สรุปเนื้อหาทดสอบสำหรับการเขียนหน่วยทดสอบ',
            'knowledge_gained' => 'ความรู้ที่ได้รับทดสอบสำหรับการเขียนหน่วยทดสอบ',
            'application_plan' => 'แนวทางการนำไปใช้ทดสอบสำหรับการเขียนหน่วยทดสอบ',
        ]);

        $this->assertSame($teacher->id, $report->user_id);
        $this->assertSame(TrainingReportStatus::Draft, $report->status);
        $this->assertSame(AiGenerationStatus::NotGenerated, $report->ai_status);
        $this->assertNotEmpty($report->uuid);
    }

    public function test_submit_moves_draft_to_submitted(): void
    {
        $report = TrainingReport::factory()->create(['status' => TrainingReportStatus::Draft]);

        $submitted = $this->service->submit($report);

        $this->assertSame(TrainingReportStatus::Submitted, $submitted->status);
        $this->assertNotNull($submitted->submitted_at);
    }

    public function test_submit_fails_when_report_already_submitted(): void
    {
        $report = TrainingReport::factory()->submitted()->create();

        $this->expectException(ValidationException::class);

        $this->service->submit($report);
    }

    public function test_approve_marks_report_approved_with_reviewer(): void
    {
        $report = TrainingReport::factory()->submitted()->create();
        $reviewer = User::factory()->create();
        $reviewer->assignRole(UserRole::Reviewer->value);

        $approved = $this->service->approve($report, $reviewer);

        $this->assertSame(TrainingReportStatus::Approved, $approved->status);
        $this->assertSame($reviewer->id, $approved->reviewed_by);
        $this->assertNotNull($approved->reviewed_at);
    }

    public function test_reject_requires_submitted_status(): void
    {
        $report = TrainingReport::factory()->create(['status' => TrainingReportStatus::Draft]);
        $reviewer = User::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->reject($report, $reviewer, 'ข้อมูลไม่ครบถ้วน');
    }

    public function test_update_is_blocked_once_report_is_approved(): void
    {
        $report = TrainingReport::factory()->approved()->create();

        $this->expectException(ValidationException::class);

        $this->service->update($report, ['course_title' => 'ชื่อใหม่']);
    }

    public function test_request_ai_generation_dispatches_job_and_marks_processing(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'model' => 'gpt-4o-mini',
                'choices' => [
                    ['message' => ['content' => 'เนื้อหารายงานที่ AI ร่างให้สำหรับการทดสอบ']],
                ],
                'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50, 'total_tokens' => 150],
            ], 200),
        ]);

        config(['openai.api_key' => 'test-key']);

        $report = TrainingReport::factory()->create(['status' => TrainingReportStatus::Draft]);
        $teacher = $report->user;

        $result = $this->service->requestAiGeneration($report, $teacher);

        // เนื่องจาก QUEUE_CONNECTION=sync ในสภาพแวดล้อมทดสอบ งานจะถูกประมวลผลทันที
        $this->assertSame(AiGenerationStatus::Generated, $result->fresh()->ai_status);
        $this->assertNotNull($result->fresh()->ai_generated_content);
        $this->assertDatabaseHas('ai_generation_logs', [
            'training_report_id' => $report->id,
            'status' => 'success',
        ]);
    }
}
