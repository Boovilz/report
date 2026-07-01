<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource: SchoolResource
 *
 * แปลงข้อมูล Model School ให้อยู่ในรูปแบบ JSON ที่เหมาะสำหรับส่งออกผ่าน REST API
 * ควบคุมว่าฟิลด์ใดจะถูกเปิดเผยสู่ภายนอก แยกจากโครงสร้างตารางในฐานข้อมูลโดยตรง
 *
 * @mixin \App\Models\School
 */
class SchoolResource extends JsonResource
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
            'code' => $this->code,
            'name' => $this->name,
            'affiliation' => $this->affiliation,
            'education_service_area' => $this->education_service_area,
            'district' => $this->district,
            'province' => $this->province,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_active' => $this->is_active,
        ];
    }
}
