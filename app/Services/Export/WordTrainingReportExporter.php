<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Models\TrainingReport;
use App\Services\Export\Contracts\TrainingReportExporterInterface;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Font;
use PhpOffice\PhpWord\Style\Paragraph;

/**
 * Service: WordTrainingReportExporter
 *
 * สร้างไฟล์เอกสาร Microsoft Word (.docx) ของรายงานผลการอบรม โดยใช้ไลบรารี PHPWord
 * จัดรูปแบบเอกสารให้ใกล้เคียงแบบฟอร์มราชการไทยทั่วไป (ฟอนต์ TH Sarabun New ขนาด 16pt)
 * ประกอบด้วยหัวเรื่อง ตารางข้อมูลการอบรม เนื้อหาที่ครูกรอก และเนื้อหาที่ AI ร่างให้ (ถ้ามี)
 */
class WordTrainingReportExporter implements TrainingReportExporterInterface
{
    private const FONT_NAME = 'TH Sarabun New';

    private const FONT_SIZE = 16;

    private const HEADING_FONT_SIZE = 18;

    /**
     * {@inheritDoc}
     */
    public function export(TrainingReport $trainingReport): string
    {
        $phpWord = new PhpWord();
        $this->configureDefaultStyle($phpWord);

        $section = $phpWord->addSection([
            'marginTop' => 1200,
            'marginBottom' => 1200,
            'marginLeft' => 1200,
            'marginRight' => 1200,
        ]);

        $this->addTitle($section);
        $this->addTrainingInfoTable($section, $trainingReport);
        $this->addNarrativeSection($section, 'วัตถุประสงค์ของการเข้าอบรม', $trainingReport->objectives);
        $this->addNarrativeSection($section, 'สรุปเนื้อหาการอบรม', $trainingReport->content_summary);
        $this->addNarrativeSection($section, 'ความรู้และทักษะที่ได้รับ', $trainingReport->knowledge_gained);
        $this->addNarrativeSection($section, 'แนวทางการนำไปประยุกต์ใช้ในการปฏิบัติงาน', $trainingReport->application_plan);

        if (filled($trainingReport->ai_generated_content)) {
            $this->addNarrativeSection($section, 'รายงานฉบับสมบูรณ์ (ร่างโดยระบบ AI)', $trainingReport->ai_generated_content);
        }

        $this->addSignatureBlock($section);

        return $this->renderToString($phpWord);
    }

    /**
     * {@inheritDoc}
     */
    public function extension(): string
    {
        return 'docx';
    }

    /**
     * กำหนดฟอนต์และรูปแบบย่อหน้าเริ่มต้นของทั้งเอกสารให้เป็นมาตรฐานเอกสารราชการไทย
     */
    private function configureDefaultStyle(PhpWord $phpWord): void
    {
        $phpWord->setDefaultFontName(self::FONT_NAME);
        $phpWord->setDefaultFontSize(self::FONT_SIZE);
        $phpWord->setDefaultParagraphStyle([
            'alignment' => Jc::BOTH,
            'spaceAfter' => 120,
            'lineHeight' => 1.5,
        ]);
    }

    /**
     * เพิ่มหัวเรื่องหลักของเอกสาร
     */
    private function addTitle(Section $section): void
    {
        $section->addText(
            'รายงานผลการเข้ารับการอบรม',
            ['name' => self::FONT_NAME, 'size' => self::HEADING_FONT_SIZE, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 200],
        );
    }

    /**
     * เพิ่มตารางแสดงข้อมูลหลักสูตร/การอบรมโดยสรุป
     */
    private function addTrainingInfoTable(Section $section, TrainingReport $trainingReport): void
    {
        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => '999999',
            'cellMargin' => 80,
            'width' => 100 * 50,
            'unit' => 'pct',
        ]);

        $labelStyle = ['bold' => true, 'name' => self::FONT_NAME, 'size' => self::FONT_SIZE];
        $valueStyle = ['name' => self::FONT_NAME, 'size' => self::FONT_SIZE];

        $rows = [
            ['ชื่อผู้จัดทำรายงาน', $trainingReport->user->name],
            ['โรงเรียน/สังกัด', $trainingReport->school?->name ?? '-'],
            ['ชื่อหลักสูตร/โครงการอบรม', $trainingReport->course_title],
            ['หน่วยงานผู้จัดอบรม', $trainingReport->organizer],
            ['รูปแบบการอบรม', $trainingReport->training_type->getLabel()],
            ['สถานที่จัดอบรม', $trainingReport->location ?? '-'],
            [
                'ระยะเวลาอบรม',
                sprintf(
                    '%s ถึง %s (รวม %s ชั่วโมง)',
                    $trainingReport->start_date->translatedFormat('d F Y'),
                    $trainingReport->end_date->translatedFormat('d F Y'),
                    (string) $trainingReport->total_hours,
                ),
            ],
        ];

        foreach ($rows as [$label, $value]) {
            $table->addRow();
            $table->addCell(2500)->addText($label, $labelStyle);
            $table->addCell(6500)->addText($value, $valueStyle);
        }

        $section->addTextBreak(1);
    }

    /**
     * เพิ่มหัวข้อย่อยพร้อมเนื้อหาบรรยาย (ใช้ซ้ำสำหรับหลายหัวข้อในเอกสาร)
     */
    private function addNarrativeSection(Section $section, string $heading, string $content): void
    {
        $section->addText($heading, [
            'name' => self::FONT_NAME,
            'size' => self::FONT_SIZE,
            'bold' => true,
            'underline' => 'single',
        ]);

        $section->addText($content, ['name' => self::FONT_NAME, 'size' => self::FONT_SIZE]);
        $section->addTextBreak(1);
    }

    /**
     * เพิ่มส่วนลงลายมือชื่อผู้รายงานและผู้รับรองท้ายเอกสาร
     */
    private function addSignatureBlock(Section $section): void
    {
        $section->addTextBreak(2);

        $signatureStyle = new Paragraph(['alignment' => Jc::CENTER]);

        $section->addText('ลงชื่อ ...................................................... ผู้รายงาน', null, $signatureStyle);
        $section->addTextBreak(1);
        $section->addText('ลงชื่อ ...................................................... ผู้ตรวจสอบ/ผู้บังคับบัญชา', null, $signatureStyle);
    }

    /**
     * แปลงเอกสาร PhpWord ให้เป็นเนื้อหาไฟล์ .docx แบบ binary string
     * ใช้การเขียนลงไฟล์ชั่วคราวก่อน เนื่องจาก PHPWord ยังไม่รองรับการ stream ออกมาเป็น string โดยตรง
     */
    private function renderToString(PhpWord $phpWord): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'training_report_').'.docx';

        try {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($temporaryPath);

            return file_get_contents($temporaryPath);
        } finally {
            if (file_exists($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }
}
