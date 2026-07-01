{{--
    View: exports.training-report-pdf

    เทมเพลตสำหรับสร้างไฟล์ PDF ของรายงานผลการอบรมผ่าน DomPDF
    ใช้ฟอนต์ไทย "Garuda" (สัญญาอนุญาต GPL-2+ with Font exception จากโครงการ TLWG)
    ที่แนบมากับโปรเจกต์ใน resources/fonts/thai เพื่อให้แสดงผลภาษาไทยได้ถูกต้อง
    บนเซิร์ฟเวอร์ทุกเครื่องโดยไม่ต้องพึ่งพาฟอนต์ที่ติดตั้งไว้ล่วงหน้าในระบบปฏิบัติการ
--}}
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>รายงานผลการเข้ารับการอบรม</title>
    <style>
        @font-face {
            font-family: 'Garuda';
            src: url('{{ $fontRegular }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: 'Garuda';
            src: url('{{ $fontBold }}') format('truetype');
            font-weight: bold;
            font-style: normal;
        }

        body {
            font-family: 'Garuda', sans-serif;
            font-size: 14px;
            line-height: 1.7;
            color: #1f2937;
        }

        h1 {
            text-align: center;
            font-size: 20px;
            margin-bottom: 20px;
        }

        table.info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        table.info-table td {
            border: 1px solid #9ca3af;
            padding: 6px 8px;
            vertical-align: top;
        }

        table.info-table td.label {
            width: 28%;
            font-weight: bold;
            background-color: #f3f4f6;
        }

        h2.section-heading {
            font-size: 15px;
            border-bottom: 1px solid #1f2937;
            padding-bottom: 4px;
            margin-top: 18px;
            margin-bottom: 8px;
        }

        p.section-content {
            text-align: justify;
            margin: 0 0 10px 0;
            white-space: pre-line;
        }

        .signature-block {
            margin-top: 60px;
            text-align: center;
        }

        .signature-line {
            margin-top: 40px;
        }
    </style>
</head>
<body>
    <h1>รายงานผลการเข้ารับการอบรม</h1>

    <table class="info-table">
        <tr>
            <td class="label">ชื่อผู้จัดทำรายงาน</td>
            <td>{{ $trainingReport->user->name }}</td>
        </tr>
        <tr>
            <td class="label">โรงเรียน/สังกัด</td>
            <td>{{ $trainingReport->school?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">ชื่อหลักสูตร/โครงการอบรม</td>
            <td>{{ $trainingReport->course_title }}</td>
        </tr>
        <tr>
            <td class="label">หน่วยงานผู้จัดอบรม</td>
            <td>{{ $trainingReport->organizer }}</td>
        </tr>
        <tr>
            <td class="label">รูปแบบการอบรม</td>
            <td>{{ $trainingReport->training_type->getLabel() }}</td>
        </tr>
        <tr>
            <td class="label">สถานที่จัดอบรม</td>
            <td>{{ $trainingReport->location ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">ระยะเวลาอบรม</td>
            <td>
                {{ $trainingReport->start_date->translatedFormat('d F Y') }}
                ถึง
                {{ $trainingReport->end_date->translatedFormat('d F Y') }}
                (รวม {{ $trainingReport->total_hours }} ชั่วโมง)
            </td>
        </tr>
    </table>

    <h2 class="section-heading">วัตถุประสงค์ของการเข้าอบรม</h2>
    <p class="section-content">{{ $trainingReport->objectives }}</p>

    <h2 class="section-heading">สรุปเนื้อหาการอบรม</h2>
    <p class="section-content">{{ $trainingReport->content_summary }}</p>

    <h2 class="section-heading">ความรู้และทักษะที่ได้รับ</h2>
    <p class="section-content">{{ $trainingReport->knowledge_gained }}</p>

    <h2 class="section-heading">แนวทางการนำไปประยุกต์ใช้ในการปฏิบัติงาน</h2>
    <p class="section-content">{{ $trainingReport->application_plan }}</p>

    @if ($trainingReport->ai_generated_content)
        <h2 class="section-heading">รายงานฉบับสมบูรณ์ (ร่างโดยระบบ AI)</h2>
        <p class="section-content">{{ $trainingReport->ai_generated_content }}</p>
    @endif

    <div class="signature-block">
        <div class="signature-line">ลงชื่อ ...................................................... ผู้รายงาน</div>
        <div class="signature-line">ลงชื่อ ...................................................... ผู้ตรวจสอบ/ผู้บังคับบัญชา</div>
    </div>
</body>
</html>
