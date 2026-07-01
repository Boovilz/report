<?php

declare(strict_types=1);

namespace App\Http\Requests\TrainingReport;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request: RejectTrainingReportRequest
 *
 * ตรวจสอบความถูกต้องของข้อมูลก่อนตีกลับรายงานผลการอบรม บังคับให้ต้องระบุเหตุผลเสมอ
 * เพื่อให้ครูเจ้าของรายงานทราบว่าต้องแก้ไขส่วนใดก่อนส่งใหม่
 */
class RejectTrainingReportRequest extends FormRequest
{
    /**
     * ตรวจสอบสิทธิ์การเข้าถึง: มอบหมายให้ Laravel Policy (TrainingReportPolicy@review) ตัดสินใจแทน
     */
    public function authorize(): bool
    {
        return $this->user()?->can('review', $this->route('training_report')) ?? false;
    }

    /**
     * กฎการตรวจสอบข้อมูลนำเข้าของฟอร์มตีกลับรายงาน
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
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
            'rejection_reason.required' => 'กรุณาระบุเหตุผลในการตีกลับรายงาน',
            'rejection_reason.min' => 'กรุณาระบุเหตุผลในการตีกลับให้ชัดเจนมากขึ้น',
        ];
    }
}
