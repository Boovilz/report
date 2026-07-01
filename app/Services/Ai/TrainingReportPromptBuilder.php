<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\TrainingReport;

/**
 * Service: TrainingReportPromptBuilder
 *
 * ทำหน้าที่ประกอบ (compose) ข้อความ System Prompt และ User Prompt ภาษาไทย
 * จากข้อมูลดิบที่ครูกรอกไว้ในรายงานผลการอบรม (TrainingReport) เพื่อส่งให้ OpenAiService
 * นำไปร่างเป็นเนื้อหารายงานฉบับสมบูรณ์ในรูปแบบที่เหมาะสำหรับใช้ในราชการ
 *
 * แยกออกมาเป็นคลาสต่างหาก (แทนที่จะฝังอยู่ใน Service หลัก) เพื่อให้ปรับปรุง/ทดสอบ
 * รูปแบบ Prompt ได้อย่างอิสระ โดยไม่กระทบ logic การเรียก API หรือการบันทึกผลลัพธ์
 */
class TrainingReportPromptBuilder
{
    /**
     * ข้อความกำหนดบทบาทของ AI (System Prompt) ใช้ควบคุมโทนและรูปแบบผลลัพธ์ให้คงที่ทุกครั้ง
     */
    public function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
            คุณคือผู้ช่วยเขียนรายงานราชการที่เชี่ยวชาญด้านการศึกษาไทย มีหน้าที่ร่าง
            "รายงานผลการเข้ารับการอบรม" ฉบับสมบูรณ์ให้ครูนำไปใช้เป็นเอกสารประกอบการรายงานผล
            ต่อผู้บังคับบัญชา โดยยึดหลักดังนี้

            1. ใช้ภาษาไทยที่เป็นทางการ สุภาพ เหมาะสมกับเอกสารราชการ
            2. จัดโครงสร้างเนื้อหาเป็นหัวข้อที่ชัดเจน ได้แก่ บทนำ, วัตถุประสงค์ของการอบรม,
               สรุปเนื้อหาที่ได้รับจากการอบรม, ความรู้และทักษะที่ได้รับ, แนวทางการนำไปประยุกต์ใช้
               ในการปฏิบัติงาน และบทสรุป
            3. ห้ามสร้างข้อมูลข้อเท็จจริงที่ไม่ได้รับมาจากผู้ใช้งาน (ห้าม hallucinate ตัวเลขหรือชื่อ
               หน่วยงานที่ไม่ได้ระบุ) ให้ใช้ข้อมูลที่ได้รับมาขยายความให้สละสลวยและเป็นระบบเท่านั้น
            4. ความยาวเนื้อหาโดยรวมประมาณ 400-700 คำ
            5. ตอบกลับเป็นเนื้อหารายงานล้วน ๆ ไม่ต้องมีคำนำหรือคำลงท้ายแบบแชท
            PROMPT;
    }

    /**
     * ข้อความคำขอ (User Prompt) ที่ประกอบจากข้อมูลจริงของรายงานผลการอบรมฉบับนี้
     */
    public function buildUserPrompt(TrainingReport $trainingReport): string
    {
        return sprintf(
            <<<'PROMPT'
                กรุณาร่างรายงานผลการเข้ารับการอบรมจากข้อมูลต่อไปนี้

                ชื่อหลักสูตร/โครงการอบรม: %s
                หน่วยงานผู้จัดอบรม: %s
                รูปแบบการอบรม: %s
                สถานที่จัดอบรม: %s
                ระยะเวลาอบรม: วันที่ %s ถึงวันที่ %s (รวม %s ชั่วโมง)

                วัตถุประสงค์ของการเข้าอบรมที่ครูระบุ:
                %s

                สรุปเนื้อหาการอบรมที่ครูระบุ:
                %s

                ความรู้/ทักษะที่ได้รับที่ครูระบุ:
                %s

                แนวทางการนำไปประยุกต์ใช้ที่ครูระบุ:
                %s
                PROMPT,
            $trainingReport->course_title,
            $trainingReport->organizer,
            $trainingReport->training_type->getLabel(),
            $trainingReport->location ?? 'ไม่ระบุ',
            $trainingReport->start_date->translatedFormat('d F Y'),
            $trainingReport->end_date->translatedFormat('d F Y'),
            (string) $trainingReport->total_hours,
            $trainingReport->objectives,
            $trainingReport->content_summary,
            $trainingReport->knowledge_gained,
            $trainingReport->application_plan,
        );
    }
}
