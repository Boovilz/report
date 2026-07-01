<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource: TrainingReportResource
 *
 * แปลงข้อมูล Model TrainingReport ให้อยู่ในรูปแบบ JSON ที่เหมาะสำหรับส่งออกผ่าน REST API
 * รวมข้อมูลความสัมพันธ์ (โรงเรียน, ผู้ตรวจสอบ) แบบย่อ เพื่อลดจำนวนคำขอ (request) ที่ client ต้องยิงซ้ำ
 *
 * @mixin \App\Models\TrainingReport
 */
class TrainingReportResource extends JsonResource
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
            'uuid' => $this->uuid,
            'course_title' => $this->course_title,
            'organizer' => $this->organizer,
            'training_type' => $this->training_type,
            'location' => $this->location,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'total_hours' => (float) $this->total_hours,
            'objectives' => $this->objectives,
            'content_summary' => $this->content_summary,
            'knowledge_gained' => $this->knowledge_gained,
            'application_plan' => $this->application_plan,
            'ai_generated_content' => $this->ai_generated_content,
            'ai_status' => $this->ai_status,
            'ai_generated_at' => $this->ai_generated_at?->toIso8601String(),
            'ai_error_message' => $this->ai_error_message,
            'status' => $this->status,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'is_editable' => $this->isEditable(),
            'school' => new SchoolResource($this->whenLoaded('school')),
            'reviewer' => $this->whenLoaded('reviewer', fn () => [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
