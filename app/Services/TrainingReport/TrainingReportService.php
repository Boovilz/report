<?php

declare(strict_types=1);

namespace App\Services\TrainingReport;

use App\Enums\AiGenerationStatus;
use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Enums\TrainingReportStatus;
use App\Jobs\ExportTrainingReportJob;
use App\Jobs\GenerateTrainingReportContentJob;
use App\Models\TrainingReport;
use App\Models\TrainingReportExport;
use App\Models\User;
use App\Repositories\Contracts\TrainingReportRepositoryInterface;
use Illuminate\Validation\ValidationException;

/**
 * Service: TrainingReportService
 *
 * ชั้น business logic หลักของ "รายงานผลการอบรม" รวมกฎเกณฑ์ทางธุรกิจทั้งหมดไว้ในที่เดียว
 * เช่น การสร้าง/แก้ไขรายงาน การส่งตรวจสอบ (submit) การอนุมัติ/ตีกลับ (review)
 * และการสั่งงานเบื้องหลัง (AI generation, export) โดยไม่ปะปนกับชั้นการเข้าถึงข้อมูล (Repository)
 * หรือชั้นนำเสนอผล (Filament Resource / API Controller)
 */
class TrainingReportService
{
    public function __construct(
        private readonly TrainingReportRepositoryInterface $trainingReportRepository,
    ) {}

    /**
     * สร้างรายงานผลการอบรมฉบับใหม่ในสถานะ "ร่าง" ให้ครูผู้ใช้งาน
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $author, array $attributes): TrainingReport
    {
        $attributes['user_id'] = $author->id;
        $attributes['school_id'] ??= $author->school_id;
        $attributes['status'] = TrainingReportStatus::Draft;
        $attributes['ai_status'] = AiGenerationStatus::NotGenerated;

        return $this->trainingReportRepository->create($attributes);
    }

    /**
     * แก้ไขข้อมูลรายงานผลการอบรม อนุญาตเฉพาะกรณีรายงานยังอยู่ในสถานะที่แก้ไขได้
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException เมื่อรายงานอยู่ในสถานะที่ไม่อนุญาตให้แก้ไข
     */
    public function update(TrainingReport $trainingReport, array $attributes): TrainingReport
    {
        $this->assertEditable($trainingReport);

        return $this->trainingReportRepository->update($trainingReport, $attributes);
    }

    /**
     * ลบรายงานผลการอบรม (soft delete) อนุญาตเฉพาะกรณีรายงานยังอยู่ในสถานะที่แก้ไขได้
     *
     * @throws ValidationException เมื่อรายงานอยู่ในสถานะที่ไม่อนุญาตให้ลบ
     */
    public function delete(TrainingReport $trainingReport): bool
    {
        $this->assertEditable($trainingReport);

        return $this->trainingReportRepository->delete($trainingReport);
    }

    /**
     * ส่งรายงานเพื่อรอการตรวจสอบจากผู้บริหาร/เจ้าหน้าที่ (Draft/Rejected -> Submitted)
     *
     * @throws ValidationException เมื่อรายงานไม่อยู่ในสถานะที่ส่งตรวจได้
     */
    public function submit(TrainingReport $trainingReport): TrainingReport
    {
        $this->assertEditable($trainingReport);

        return $this->trainingReportRepository->update($trainingReport, [
            'status' => TrainingReportStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    /**
     * อนุมัติรายงานผลการอบรม (Submitted -> Approved)
     *
     * @throws ValidationException เมื่อรายงานไม่ได้อยู่ในสถานะ "รอตรวจสอบ"
     */
    public function approve(TrainingReport $trainingReport, User $reviewer): TrainingReport
    {
        $this->assertSubmitted($trainingReport);

        return $this->trainingReportRepository->update($trainingReport, [
            'status' => TrainingReportStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    /**
     * ตีกลับรายงานผลการอบรมพร้อมเหตุผล (Submitted -> Rejected)
     *
     * @throws ValidationException เมื่อรายงานไม่ได้อยู่ในสถานะ "รอตรวจสอบ"
     */
    public function reject(TrainingReport $trainingReport, User $reviewer, string $reason): TrainingReport
    {
        $this->assertSubmitted($trainingReport);

        return $this->trainingReportRepository->update($trainingReport, [
            'status' => TrainingReportStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * สั่งให้ระบบ AI ร่างเนื้อหารายงานฉบับนี้แบบเบื้องหลัง (queued)
     * ตั้งสถานะเป็น "กำลังร่างด้วย AI" ทันทีเพื่อป้องกันผู้ใช้กดสั่งซ้ำระหว่างรอคิวประมวลผล
     *
     * @throws ValidationException เมื่อรายงานไม่อยู่ในสถานะที่แก้ไขได้
     */
    public function requestAiGeneration(TrainingReport $trainingReport, User $requestedBy): TrainingReport
    {
        $this->assertEditable($trainingReport);

        $trainingReport = $this->trainingReportRepository->update($trainingReport, [
            'ai_status' => AiGenerationStatus::Processing,
        ]);

        GenerateTrainingReportContentJob::dispatch($trainingReport, $requestedBy);

        return $trainingReport;
    }

    /**
     * สั่งส่งออกรายงานฉบับนี้เป็นไฟล์เอกสาร (Word/PDF) แบบเบื้องหลัง (queued)
     * สร้างระเบียน TrainingReportExport สถานะ "รอดำเนินการ" ไว้ก่อน แล้วจึงมอบหมายงานเข้าคิว
     */
    public function requestExport(TrainingReport $trainingReport, User $requestedBy, ExportFormat $format): TrainingReportExport
    {
        $exportRecord = TrainingReportExport::query()->create([
            'training_report_id' => $trainingReport->id,
            'requested_by' => $requestedBy->id,
            'format' => $format,
            'status' => ExportStatus::Pending,
        ]);

        ExportTrainingReportJob::dispatch($exportRecord);

        return $exportRecord;
    }

    /**
     * ตรวจสอบว่ารายงานอยู่ในสถานะที่แก้ไขได้ (draft/rejected) มิฉะนั้นโยนข้อผิดพลาดการตรวจสอบ
     *
     * @throws ValidationException
     */
    private function assertEditable(TrainingReport $trainingReport): void
    {
        if (! $trainingReport->status->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'ไม่สามารถแก้ไขรายงานฉบับนี้ได้ เนื่องจากอยู่ในสถานะ "'.$trainingReport->status->getLabel().'"',
            ]);
        }
    }

    /**
     * ตรวจสอบว่ารายงานอยู่ในสถานะ "รอตรวจสอบ" เท่านั้นจึงจะอนุมัติ/ตีกลับได้
     *
     * @throws ValidationException
     */
    private function assertSubmitted(TrainingReport $trainingReport): void
    {
        if ($trainingReport->status !== TrainingReportStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => 'สามารถอนุมัติ/ตีกลับได้เฉพาะรายงานที่อยู่ในสถานะ "รอตรวจสอบ" เท่านั้น',
            ]);
        }
    }
}
