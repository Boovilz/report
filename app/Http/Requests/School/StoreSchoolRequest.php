<?php

declare(strict_types=1);

namespace App\Http\Requests\School;

use App\Models\School;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request: StoreSchoolRequest
 *
 * ตรวจสอบความถูกต้องของข้อมูลก่อนสร้างข้อมูลโรงเรียนใหม่
 */
class StoreSchoolRequest extends FormRequest
{
    /**
     * ตรวจสอบสิทธิ์การเข้าถึง: มอบหมายให้ Laravel Policy (SchoolPolicy@create) ตัดสินใจแทน
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', School::class) ?? false;
    }

    /**
     * กฎการตรวจสอบข้อมูลนำเข้าของฟอร์มสร้างโรงเรียน
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'unique:schools,code'],
            'name' => ['required', 'string', 'max:255'],
            'affiliation' => ['nullable', 'string', 'max:255'],
            'education_service_area' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'district' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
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
            'code.required' => 'กรุณากรอกรหัสโรงเรียน',
            'code.unique' => 'รหัสโรงเรียนนี้มีอยู่ในระบบแล้ว',
            'name.required' => 'กรุณากรอกชื่อโรงเรียน',
            'email.email' => 'กรุณากรอกอีเมลให้ถูกต้องตามรูปแบบ',
        ];
    }
}
