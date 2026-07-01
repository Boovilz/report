<?php

declare(strict_types=1);

/**
 * ไฟล์การตั้งค่า: OpenAI API
 *
 * เก็บค่าคอนฟิกทั้งหมดที่เกี่ยวข้องกับการเรียกใช้ OpenAI Chat Completions API
 * เพื่อร่างเนื้อหารายงานผลการอบรมด้วย AI ค่าจริงถูกกำหนดผ่านตัวแปรแวดล้อม (.env)
 * เพื่อไม่ให้ข้อมูลลับ (API key) หลุดไปอยู่ในซอร์สโค้ดที่ commit เข้า repository
 */
return [

    // คีย์สำหรับยืนยันตัวตนกับ OpenAI API (จำเป็นต้องตั้งค่าก่อนใช้งานจริง)
    'api_key' => env('OPENAI_API_KEY'),

    // รหัสองค์กร (Organization ID) กรณีบัญชี OpenAI ผูกกับหลายองค์กร (ไม่บังคับ)
    'organization' => env('OPENAI_ORGANIZATION'),

    // Base URL ของ OpenAI API สามารถเปลี่ยนเป็น endpoint อื่นที่รองรับ OpenAI-compatible API ได้
    'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),

    // โมเดลเริ่มต้นที่ใช้ร่างเนื้อหารายงาน
    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),

    // ระยะเวลาสูงสุด (วินาที) ที่ยอมให้รอการตอบกลับจาก API ก่อนจะถือว่า timeout
    'timeout' => (int) env('OPENAI_TIMEOUT', 60),

    // จำนวน token สูงสุดของผลลัพธ์ที่ขอให้ AI สร้าง
    'max_tokens' => (int) env('OPENAI_MAX_TOKENS', 2000),

    // ค่าความสร้างสรรค์ของเนื้อหาที่ AI ร่างให้ (0 = นิ่ง/ตรงประเด็น, 1 = สร้างสรรค์สูง)
    'temperature' => (float) env('OPENAI_TEMPERATURE', 0.6),

    // จำนวนครั้งสูงสุดที่จะลองเรียก API ใหม่อัตโนมัติหากล้มเหลวจากปัญหาเครือข่ายชั่วคราว
    'retry_times' => (int) env('OPENAI_RETRY_TIMES', 3),

    // ระยะเวลาหน่วง (มิลลิวินาที) ระหว่างการลองเรียก API ใหม่แต่ละครั้ง
    'retry_delay_ms' => (int) env('OPENAI_RETRY_DELAY_MS', 500),

];
