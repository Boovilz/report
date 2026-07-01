<?php

declare(strict_types=1);

namespace App\Http\Requests\School;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request: UpdateSchoolRequest
 *
 * ตรวจสอบความถูกต้องของข้อมูลก่อนแก้ไขข้อมูลโรงเรียนที่มีอยู่แล้ว
 */
class UpdateSchoolRequest extends FormRequest
{
    /**
     * ตรวจสอบสิทธิ์การเข้าถึง: มอบหมายให้ Laravel Policy (SchoolPolicy@update) ตัดสินใจแทน
     * โดยใช้ route model binding "school" ที่ผูกไว้ใน routes/api.php
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('school')) ?? false;
    }

    /**
     * กฎการตรวจสอบข้อมูลนำเข้าของฟอร์มแก้ไขโรงเรียน
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'sometimes', 'required', 'string', 'max:20',
                Rule::unique('schools', 'code')->ignore($this->route('school')),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'affiliation' => ['sometimes', 'nullable', 'string', 'max:255'],
            'education_service_area' => ['sometimes', 'nullable', 'string', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string'],
            'district' => ['sometimes', 'nullable', 'string', 'max:255'],
            'province' => ['sometimes', 'nullable', 'string', 'max:255'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:10'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
