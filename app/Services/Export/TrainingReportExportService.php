<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Models\TrainingReportExport;
use App\Services\Export\Contracts\TrainingReportExporterInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Service: TrainingReportExportService
 *
 * ประสานงาน (orchestrate) กระบวนการส่งออกรายงานผลการอบรมเป็นไฟล์เอกสารทั้งหมด:
 * 1. เลือก "ตัวสร้างเอกสาร" (Exporter) ที่เหมาะสมตามรูปแบบไฟล์ที่ร้องขอ (Word/PDF)
 * 2. สั่งสร้างเนื้อหาไฟล์ผ่าน Exporter ที่เลือก
 * 3. จัดเก็บไฟล์ผลลัพธ์ผ่าน Laravel Filesystem
 * 4. อัปเดตสถานะ/พาธไฟล์ลงบันทึก TrainingReportExport เพื่อให้ผู้ใช้ดาวน์โหลดภายหลังได้
 *
 * เป็นจุดเดียวที่ถูกเรียกจาก Queue Job (ExportTrainingReportJob) ทำให้ business logic
 * ของการส่งออกไฟล์ไม่กระจัดกระจายอยู่หลายที่ และสามารถทดสอบแยกจาก Job ได้อย่างอิสระ
 */
class TrainingReportExportService
{
    public function __construct(
        private readonly WordTrainingReportExporter $wordExporter,
        private readonly PdfTrainingReportExporter $pdfExporter,
    ) {}

    /**
     * ประมวลผลงานส่งออกไฟล์หนึ่งรายการ (TrainingReportExport) ให้เสร็จสมบูรณ์
     * เมธอดนี้ไม่โยนข้อผิดพลาดออกไปให้ผู้เรียกใช้ (จับ Throwable ไว้ภายใน) เพราะต้องการ
     * ให้ Job จบการทำงานแบบ "สำเร็จ" เสมอ โดยผลลัพธ์ความสำเร็จ/ล้มเหลวของการส่งออก
     * จะสะท้อนผ่านฟิลด์ status ของ TrainingReportExport แทน
     */
    public function process(TrainingReportExport $exportRecord): TrainingReportExport
    {
        $exportRecord->forceFill(['status' => ExportStatus::Processing])->save();

        $trainingReport = $exportRecord->trainingReport;
        $exporter = $this->resolveExporter($exportRecord->format);
        $disk = 'local';

        try {
            $fileContent = $exporter->export($trainingReport);

            $path = sprintf(
                'training-reports/%d/exports/%s.%s',
                $trainingReport->id,
                (string) Str::uuid(),
                $exporter->extension(),
            );

            Storage::disk($disk)->put($path, $fileContent);

            $exportRecord->forceFill([
                'status' => ExportStatus::Completed,
                'file_path' => $path,
                'disk' => $disk,
                'file_size' => strlen($fileContent),
                'completed_at' => now(),
                'error_message' => null,
            ])->save();
        } catch (Throwable $exception) {
            Log::warning('training_report_export_failed', [
                'training_report_export_id' => $exportRecord->id,
                'message' => $exception->getMessage(),
            ]);

            $exportRecord->forceFill([
                'status' => ExportStatus::Failed,
                'error_message' => $exception->getMessage(),
            ])->save();
        }

        return $exportRecord->refresh();
    }

    /**
     * เลือก Exporter ที่สอดคล้องกับรูปแบบไฟล์ที่ร้องขอ (Strategy Pattern)
     */
    private function resolveExporter(ExportFormat $format): TrainingReportExporterInterface
    {
        return match ($format) {
            ExportFormat::Docx => $this->wordExporter,
            ExportFormat::Pdf => $this->pdfExporter,
        };
    }
}
