<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Enum: ExportFormat
 *
 * แทนรูปแบบไฟล์เอกสารที่สามารถส่งออกรายงานผลการอบรมได้
 */
enum ExportFormat: string implements HasLabel
{
    case Docx = 'docx';
    case Pdf = 'pdf';

    public function getLabel(): string
    {
        return match ($this) {
            self::Docx => 'เอกสาร Word (.docx)',
            self::Pdf => 'เอกสาร PDF (.pdf)',
        };
    }

    /**
     * นามสกุลไฟล์จริงที่ใช้ตั้งชื่อไฟล์ผลลัพธ์
     */
    public function extension(): string
    {
        return $this->value;
    }

    /**
     * MIME type มาตรฐานของรูปแบบไฟล์นี้ ใช้ตอนส่งไฟล์ให้ผู้ใช้ดาวน์โหลด
     */
    public function mimeType(): string
    {
        return match ($this) {
            self::Docx => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            self::Pdf => 'application/pdf',
        };
    }
}
