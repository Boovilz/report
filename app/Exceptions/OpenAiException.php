<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception: OpenAiException
 *
 * โยนข้อผิดพลาดนี้เมื่อการเรียก OpenAI API ล้มเหลว ไม่ว่าจะด้วยสาเหตุเครือข่าย
 * การตอบกลับผิดรูปแบบ หรือ OpenAI ปฏิเสธคำขอ (เช่น API key ไม่ถูกต้อง, เกินโควตา)
 * ผู้เรียกใช้งาน (Job/Service) ควรดักจับ exception นี้เพื่อบันทึกสถานะ "failed" ให้ผู้ใช้ทราบ
 */
class OpenAiException extends RuntimeException {}
