<?php

declare(strict_types=1);

namespace App\Http\Requests\TrainingReport;

use App\Enums\TrainingType;
use App\Models\TrainingReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request: StoreTrainingReportRequest
 *
 * ตรวจสอบความถูกต้องของข้อมูลก่อนสร้างรายงานผลการอบรมฉบับใหม่
 * แยกกฎการตรวจสอบ (validation rules) ออกจาก Controller ตามหลัก Form Request Validation
 * เพื่อให้ Controller ทำหน้าที่เพียงประสานงาน ไม่ปะปนกับ logic การตรวจสอบข้อมูล
 */
class StoreTrainingReportRequest extends FormRequest
{
    /**
     * ตรวจสอบสิทธิ์การเข้าถึง: มอบหมายให้ Laravel Policy (TrainingReportPolicy@create) ตัดสินใจแทน
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', TrainingReport::class) ?? false;
    }

    /**
     * กฎการตรวจสอบข้อมูลนำเข้าของฟอร์มสร้างรายงานผลการอบรม
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'course_title' => ['required', 'string', 'max:255'],
            'organizer' => ['required', 'string', 'max:255'],
            'training_type' => ['required', Rule::enum(TrainingType::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'total_hours' => ['required', 'numeric', 'min:0.5', 'max:1000'],
            'objectives' => ['required', 'string', 'min:10'],
            'content_summary' => ['required', 'string', 'min:10'],
            'knowledge_gained' => ['required', 'string', 'min:10'],
            'application_plan' => ['required', 'string', 'min:10'],
        ];
    }

    /**
     * ข้อความแจ้งเตือนภาษาไทยสำหรับแต่ละกฎการตรวจสอบ (override ข้อความ default ของ Laravel)
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_title.required' => 'กรุณากรอกชื่อหลักสูตร/โครงการอบรม',
            'organizer.required' => 'กรุณากรอกหน่วยงานผู้จัดอบรม',
            'training_type.required' => 'กรุณาเลือกรูปแบบการอบรม',
            'start_date.required' => 'กรุณาระบุวันที่เริ่มอบรม',
            'end_date.required' => 'กรุณาระบุวันที่สิ้นสุดอบรม',
            'end_date.after_or_equal' => 'วันที่สิ้นสุดอบรมต้องไม่มาก่อนวันที่เริ่มอบรม',
            'total_hours.required' => 'กรุณาระบุจำนวนชั่วโมงการอบรม',
            'total_hours.min' => 'จำนวนชั่วโมงการอบรมต้องมากกว่า 0',
            'objectives.required' => 'กรุณากรอกวัตถุประสงค์ของการเข้าอบรม',
            'content_summary.required' => 'กรุณากรอกสรุปเนื้อหาการอบรม',
            'knowledge_gained.required' => 'กรุณากรอกความรู้/ทักษะที่ได้รับ',
            'application_plan.required' => 'กรุณากรอกแนวทางการนำไปประยุกต์ใช้',
        ];
    }
}
