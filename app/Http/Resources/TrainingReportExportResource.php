<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource: TrainingReportExportResource
 *
 * แปลงข้อมูล Model TrainingReportExport ให้อยู่ในรูปแบบ JSON สำหรับตอบกลับผ่าน REST API
 * ใช้ให้ผู้ใช้งานฝั่ง client ตรวจสอบความคืบหน้าของงานส่งออกไฟล์ (polling สถานะ)
 *
 * @mixin \App\Models\TrainingReportExport
 */
class TrainingReportExportResource extends JsonResource
{
    /**
     * แปลง Resource ให้เป็น array สำหรับตอบกลับเป็น JSON
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'format' => $this->format,
            'status' => $this->status,
            'file_size' => $this->file_size,
            'error_message' => $this->error_message,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'download_url' => $this->status->value === 'completed'
                ? route('api.training-reports.exports.download', [
                    'training_report' => $this->training_report_id,
                    'export' => $this->id,
                ])
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
