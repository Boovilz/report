<?php

declare(strict_types=1);

namespace App\Services\Export\Contracts;

use App\Models\TrainingReport;

/**
 * Interface: TrainingReportExporterInterface
 *
 * สัญญา (contract) ของ "ตัวสร้างเอกสาร" รายงานผลการอบรมในรูปแบบไฟล์ต่าง ๆ
 * ออกแบบตาม Strategy Pattern เพื่อให้เพิ่มรูปแบบไฟล์ใหม่ในอนาคต (เช่น ODT, Excel)
 * ได้โดยเพียงเพิ่มคลาส implementation ใหม่ โดยไม่ต้องแก้โค้ดที่เรียกใช้งานเดิม
 */
interface TrainingReportExporterInterface
{
    /**
     * สร้างเนื้อหาไฟล์เอกสารจากข้อมูลรายงานผลการอบรม แล้วคืนค่าเป็นเนื้อหาไฟล์แบบ binary string
     * เพื่อให้ผู้เรียกใช้ (Service) นำไปจัดเก็บผ่าน Laravel Filesystem ต่อได้อย่างอิสระ
     */
    public function export(TrainingReport $trainingReport): string;

    /**
     * นามสกุลไฟล์ของเอกสารที่ตัวสร้างนี้ผลิตออกมา เช่น "docx", "pdf"
     */
    public function extension(): string;
}
