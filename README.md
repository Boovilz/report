# AI Training Report

ระบบจัดการรายงานผลการเข้ารับการอบรมสำหรับครูไทย ช่วยให้ครูบันทึกข้อมูลการอบรม
ให้ระบบ AI (OpenAI) ช่วยร่างเนื้อหารายงานฉบับสมบูรณ์ ส่งออกเป็นไฟล์ Word/PDF
และให้ผู้บริหาร/เจ้าหน้าที่ตรวจสอบอนุมัติผ่านแผงควบคุมผู้ดูแลระบบ

## เทคโนโลยีที่ใช้

| ส่วนประกอบ | เทคโนโลยี |
|---|---|
| Backend Framework | Laravel 12 (PHP 8.4) |
| แผงควบคุมผู้ดูแลระบบ | Filament 4 |
| ฐานข้อมูล | MySQL 8 |
| Frontend | Tailwind CSS, Livewire (ผ่าน Filament) |
| AI | OpenAI Chat Completions API |
| สร้างเอกสาร Word | PHPWord |
| สร้างเอกสาร PDF | DomPDF (barryvdh/laravel-dompdf) |
| งานเบื้องหลัง | Laravel Queue (database driver) |
| สิทธิ์การใช้งาน | spatie/laravel-permission |
| บันทึกประวัติการใช้งาน | spatie/laravel-activitylog |
| ยืนยันตัวตน REST API | Laravel Sanctum |

## สถาปัตยกรรมของระบบ

โครงสร้างโค้ดยึดหลัก Clean Architecture / SOLID โดยแบ่งเป็นชั้นดังนี้

```
Controller / Filament Resource   → ชั้นนำเสนอผล ประสานงานเท่านั้น ไม่มี business logic
Form Request                     → ตรวจสอบความถูกต้องของข้อมูลนำเข้า (validation)
Policy                           → ตรวจสอบสิทธิ์การเข้าถึงข้อมูลของผู้ใช้แต่ละบทบาท
Service (app/Services)           → business logic หลักของระบบ
Repository (app/Repositories)    → ชั้นเข้าถึงข้อมูล แยกจาก Eloquent โดยตรงผ่าน interface
Job (app/Jobs)                   → งานเบื้องหลังที่ประมวลผลผ่าน Laravel Queue
Model (app/Models)                → Eloquent model, ใช้ SoftDeletes + LogsActivity
```

### โมดูลหลัก

- **ผู้ใช้งาน (User)** — ครู, ผู้ตรวจสอบ/ผู้บริหาร, ผู้ดูแลระบบ (บทบาทผ่าน spatie/laravel-permission)
- **โรงเรียน (School)** — ข้อมูลหลัก (master data)
- **รายงานผลการอบรม (TrainingReport)** — เอนทิตีหลักของระบบ มี Approval Workflow
  (ร่าง → รอตรวจสอบ → อนุมัติ/ตีกลับ)
- **การร่างเนื้อหาด้วย AI** — `App\Services\Ai\TrainingReportAiGenerationService`
  เรียกผ่าน `GenerateTrainingReportContentJob` (คิวเบื้องหลัง) พร้อมบันทึกประวัติ
  ทุกครั้งลงตาราง `ai_generation_logs` (audit trail + token usage)
- **การส่งออกไฟล์เอกสาร** — `App\Services\Export\TrainingReportExportService`
  เลือกใช้ `WordTrainingReportExporter` (PHPWord) หรือ `PdfTrainingReportExporter` (DomPDF)
  ตาม Strategy Pattern ผ่าน `ExportTrainingReportJob` (คิวเบื้องหลัง)

## การติดตั้ง (Local Development)

### ความต้องการของระบบ

- PHP >= 8.4 พร้อม extension: `pdo_mysql`, `mbstring`, `gd`, `zip`
- Composer 2.x
- Node.js >= 20 และ npm
- MySQL 8.x

### ขั้นตอนติดตั้ง

```bash
composer install
cp .env.example .env
php artisan key:generate

# ตั้งค่าฐานข้อมูล MySQL ในไฟล์ .env (DB_DATABASE, DB_USERNAME, DB_PASSWORD)
# ตั้งค่า OPENAI_API_KEY ในไฟล์ .env เพื่อเปิดใช้งานฟีเจอร์ร่างเนื้อหาด้วย AI

php artisan migrate --seed
php artisan storage:link

npm install
npm run build
```

### รันเซิร์ฟเวอร์และ Queue Worker

การร่างเนื้อหาด้วย AI และการส่งออกไฟล์เอกสารทำงานผ่าน Laravel Queue ต้องรัน
Queue Worker แยกต่างหากเสมอ มิฉะนั้นงานจะค้างอยู่ในสถานะ "รอดำเนินการ" ตลอดไป

```bash
php artisan serve
php artisan queue:work --tries=3
```

ในสภาพแวดล้อม production แนะนำให้ใช้ Supervisor หรือ systemd เพื่อดูแลให้
`queue:work` ทำงานต่อเนื่องและรีสตาร์ทอัตโนมัติเมื่อล้มเหลว

### เข้าใช้งานแผงควบคุมผู้ดูแลระบบ

เปิด `http://localhost:8000/admin` และเข้าสู่ระบบด้วยบัญชีที่ seed ไว้ (รหัสผ่านทั้งหมด: `password`)

| บทบาท | อีเมล |
|---|---|
| ผู้ดูแลระบบ | `admin@example.com` |
| ผู้ตรวจสอบ/ผู้บริหาร | `reviewer@example.com` |
| ครู (ตัวอย่าง, ใช้งานผ่าน REST API) | `teacher@example.com` |

## REST API (สำหรับแอปพลิเคชันภายนอก/มือถือ)

ยืนยันตัวตนผ่าน Laravel Sanctum (Bearer Token) เส้นทางทั้งหมดขึ้นต้นด้วย `/api/v1`
ดูรายการเส้นทางทั้งหมดได้ที่ `routes/api.php`

ตัวอย่างเส้นทางสำคัญ:

- `GET /api/v1/training-reports` — รายการรายงานของผู้ใช้งานปัจจุบัน
- `POST /api/v1/training-reports` — สร้างรายงานฉบับใหม่ (สถานะร่าง)
- `POST /api/v1/training-reports/{id}/generate-ai-content` — สั่งร่างเนื้อหาด้วย AI (เบื้องหลัง)
- `POST /api/v1/training-reports/{id}/submit` — ส่งรายงานเพื่อรอตรวจสอบ
- `POST /api/v1/training-reports/{id}/approve` — อนุมัติรายงาน (ผู้ตรวจสอบ/ผู้ดูแลระบบ)
- `POST /api/v1/training-reports/{id}/reject` — ตีกลับรายงานพร้อมเหตุผล
- `POST /api/v1/training-reports/{id}/export` — สั่งส่งออกไฟล์ (`format`: `docx` หรือ `pdf`)
- `GET /api/v1/training-reports/{id}/exports/{export}/download` — ดาวน์โหลดไฟล์ที่ส่งออกสำเร็จ

## ฟอนต์ภาษาไทยสำหรับไฟล์ PDF

ไฟล์ PDF ที่สร้างผ่าน DomPDF ใช้ฟอนต์ไทย **Garuda** (โครงการ TLWG, สัญญาอนุญาต
GPL-2+ with Font exception) ซึ่งแนบมาพร้อมโปรเจกต์ที่ `resources/fonts/thai/`
เพื่อให้แสดงผลภาษาไทยได้ถูกต้องในทุกสภาพแวดล้อมโดยไม่ต้องพึ่งพาฟอนต์ที่ติดตั้ง
ไว้ล่วงหน้าบนเซิร์ฟเวอร์ หากต้องการเปลี่ยนไปใช้ฟอนต์อื่น (เช่น TH Sarabun New)
ให้แทนที่ไฟล์ในโฟลเดอร์ดังกล่าวและปรับพาธใน
`App\Services\Export\PdfTrainingReportExporter`

โฟลเดอร์ `storage/fonts` ต้องมีสิทธิ์เขียนได้เสมอ (ใช้เป็น cache ของ DomPDF)

## การทดสอบ

```bash
php artisan test
```

## โครงสร้างบทบาทผู้ใช้งาน (Roles)

| บทบาท | เข้าถึงแผงควบคุม /admin | ขอบเขตการใช้งาน |
|---|---|---|
| `admin` | ✅ | จัดการข้อมูลทั้งหมดในระบบ |
| `reviewer` | ✅ | ตรวจสอบ/อนุมัติ/ตีกลับรายงานผลการอบรม |
| `teacher` | ❌ (ใช้งานผ่าน REST API) | สร้าง/แก้ไข/ส่งรายงานผลการอบรมของตนเอง |
