<?php

declare(strict_types=1);

namespace App\Http\Requests\TrainingReport;

use App\Enums\TrainingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request: UpdateTrainingReportRequest
 *
 * ตรวจสอบความถูกต้องของข้อมูลก่อนแก้ไขรายงานผลการอบรมที่มีอยู่แล้ว
 * ใช้กฎเดียวกับตอนสร้าง แต่เปลี่ยนเป็น "sometimes" เพื่อรองรับการแก้ไขแบบบางส่วน (partial update)
 */
class UpdateTrainingReportRequest extends FormRequest
{
    /**
     * ตรวจสอบสิทธิ์การเข้าถึง: มอบหมายให้ Laravel Policy (TrainingReportPolicy@update) ตัดสินใจแทน
     * โดยใช้ route model binding "training_report" ที่ผูกไว้ใน routes/api.php
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('training_report')) ?? false;
    }

    /**
     * กฎการตรวจสอบข้อมูลนำเข้าของฟอร์มแก้ไขรายงานผลการอบรม
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['sometimes', 'nullable', 'integer', 'exists:schools,id'],
            'course_title' => ['sometimes', 'required', 'string', 'max:255'],
            'organizer' => ['sometimes', 'required', 'string', 'max:255'],
            'training_type' => ['sometimes', 'required', Rule::enum(TrainingType::class)],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date', 'after_or_equal:start_date'],
            'total_hours' => ['sometimes', 'required', 'numeric', 'min:0.5', 'max:1000'],
            'objectives' => ['sometimes', 'required', 'string', 'min:10'],
            'content_summary' => ['sometimes', 'required', 'string', 'min:10'],
            'knowledge_gained' => ['sometimes', 'required', 'string', 'min:10'],
            'application_plan' => ['sometimes', 'required', 'string', 'min:10'],
        ];
    }
}
