<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Models\TrainingReportExport;
use App\Services\Export\TrainingReportExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Job: ExportTrainingReportJob
 *
 * งานเบื้องหลัง (queued job) สำหรับสร้างไฟล์เอกสาร Word/PDF ของรายงานผลการอบรม
 * ทำงานแบบ asynchronous ผ่าน Laravel Queue เนื่องจากการสร้างเอกสาร (โดยเฉพาะ PDF ที่ต้อง
 * เรนเดอร์ฟอนต์ไทย) ใช้เวลาและทรัพยากรพอสมควร ไม่เหมาะทำแบบ synchronous ระหว่าง request
 */
class ExportTrainingReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /**
     * ระยะเวลาหน่วง (วินาที) ก่อนลองประมวลผลใหม่แต่ละครั้ง เพิ่มขึ้นแบบ exponential backoff
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        private readonly TrainingReportExport $exportRecord,
    ) {}

    /**
     * ประมวลผลงาน: เรียก TrainingReportExportService เพื่อสร้างและจัดเก็บไฟล์เอกสาร
     */
    public function handle(TrainingReportExportService $exportService): void
    {
        $exportService->process($this->exportRecord);
    }

    /**
     * ถูกเรียกอัตโนมัติเมื่อ Job ล้มเหลวครบทุกครั้งที่กำหนดใน $tries แล้ว
     * บันทึกสถานะ "failed" ให้งานส่งออก เพื่อไม่ให้ค้างอยู่ที่สถานะ "processing" ตลอดไป
     */
    public function failed(Throwable $exception): void
    {
        $this->exportRecord->forceFill([
            'status' => ExportStatus::Failed,
            'error_message' => 'การส่งออกไฟล์ล้มเหลวหลังพยายามซ้ำครบตามจำนวนที่กำหนด: '.$exception->getMessage(),
        ])->save();
    }
}
