<?php

declare(strict_types=1);

namespace App\Http\Requests\TrainingReport;

use App\Enums\ExportFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request: ExportTrainingReportRequest
 *
 * ตรวจสอบความถูกต้องของข้อมูลก่อนสั่งส่งออกรายงานผลการอบรมเป็นไฟล์เอกสาร
 */
class ExportTrainingReportRequest extends FormRequest
{
    /**
     * ตรวจสอบสิทธิ์การเข้าถึง: มอบหมายให้ Laravel Policy (TrainingReportPolicy@export) ตัดสินใจแทน
     */
    public function authorize(): bool
    {
        return $this->user()?->can('export', $this->route('training_report')) ?? false;
    }

    /**
     * กฎการตรวจสอบข้อมูลนำเข้าของฟอร์มสั่งส่งออกไฟล์
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'format' => ['required', Rule::enum(ExportFormat::class)],
        ];
    }

    /**
     * ข้อความแจ้งเตือนภาษาไทยสำหรับแต่ละกฎการตรวจสอบ
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'format.required' => 'กรุณาเลือกรูปแบบไฟล์ที่ต้องการส่งออก (Word หรือ PDF)',
        ];
    }
}
