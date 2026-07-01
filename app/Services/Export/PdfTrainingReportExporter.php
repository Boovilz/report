<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Models\TrainingReport;
use App\Services\Export\Contracts\TrainingReportExporterInterface;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Service: PdfTrainingReportExporter
 *
 * สร้างไฟล์เอกสาร PDF ของรายงานผลการอบรม โดยใช้ไลบรารี DomPDF (barryvdh/laravel-dompdf)
 * เรนเดอร์จาก Blade view "exports.training-report-pdf" และฝังฟอนต์ไทย "Garuda"
 * ที่แนบมากับโปรเจกต์ (resources/fonts/thai) เพื่อให้แสดงผลภาษาไทยถูกต้องทุกสภาพแวดล้อม
 */
class PdfTrainingReportExporter implements TrainingReportExporterInterface
{
    /**
     * {@inheritDoc}
     */
    public function export(TrainingReport $trainingReport): string
    {
        $pdf = Pdf::loadView('exports.training-report-pdf', [
            'trainingReport' => $trainingReport,
            'fontRegular' => 'file://'.resource_path('fonts/thai/Garuda-Regular.ttf'),
            'fontBold' => 'file://'.resource_path('fonts/thai/Garuda-Bold.ttf'),
        ])->setPaper('a4', 'portrait');

        return $pdf->output();
    }

    /**
     * {@inheritDoc}
     */
    public function extension(): string
    {
        return 'pdf';
    }
}
