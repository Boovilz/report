<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingReports\Schemas;

use App\Enums\TrainingType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Filament Schema: TrainingReportForm
 *
 * กำหนดฟอร์มเพิ่ม/แก้ไขรายงานผลการอบรม แบ่งเป็นหมวดข้อมูลผู้เขียน ข้อมูลหลักสูตร
 * เนื้อหารายงาน และเนื้อหาที่ AI ร่างให้ (แสดงผลอย่างเดียว)
 *
 * ฟิลด์สถานะ (status/ai_status) และการตรวจสอบ (reviewed_by/reviewed_at/rejection_reason)
 * ไม่เปิดให้แก้ไขตรงจากฟอร์มนี้โดยเจตนา เนื่องจากการเปลี่ยนสถานะต้องผ่าน Action เฉพาะ
 * (อนุมัติ/ตีกลับ/สั่งร่างด้วย AI) ที่เรียกใช้ App\Services\TrainingReport\TrainingReportService
 * เพื่อรักษากฎทางธุรกิจ (เช่น การบันทึกผู้ตรวจสอบและเวลาที่ตรวจสอบให้ถูกต้องเสมอ)
 */
class TrainingReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ผู้เขียนรายงาน')
                    ->columns(2)
                    ->components([
                        Select::make('user_id')
                            ->label('ครูผู้เขียนรายงาน')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('school_id')
                            ->label('โรงเรียนต้นสังกัด')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('ข้อมูลหลักสูตรอบรม')
                    ->columns(2)
                    ->components([
                        TextInput::make('course_title')
                            ->label('ชื่อหลักสูตร/โครงการอบรม')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('organizer')
                            ->label('หน่วยงานผู้จัดอบรม')
                            ->required()
                            ->maxLength(255),
                        Select::make('training_type')
                            ->label('รูปแบบการอบรม')
                            ->options(TrainingType::class)
                            ->default(TrainingType::Onsite)
                            ->required(),
                        TextInput::make('location')
                            ->label('สถานที่จัดอบรม')
                            ->maxLength(255),
                        TextInput::make('total_hours')
                            ->label('จำนวนชั่วโมงอบรม')
                            ->required()
                            ->numeric()
                            ->minValue(0.5)
                            ->maxValue(1000)
                            ->suffix('ชั่วโมง'),
                        DatePicker::make('start_date')
                            ->label('วันที่เริ่มอบรม')
                            ->required()
                            ->native(false),
                        DatePicker::make('end_date')
                            ->label('วันที่สิ้นสุดอบรม')
                            ->required()
                            ->native(false)
                            ->afterOrEqual('start_date'),
                    ]),

                Section::make('เนื้อหารายงานที่ครูกรอก')
                    ->columns(1)
                    ->components([
                        Textarea::make('objectives')
                            ->label('วัตถุประสงค์ของการเข้าอบรม')
                            ->required()
                            ->rows(3),
                        Textarea::make('content_summary')
                            ->label('สรุปเนื้อหาการอบรม')
                            ->required()
                            ->rows(4),
                        Textarea::make('knowledge_gained')
                            ->label('ความรู้และทักษะที่ได้รับ')
                            ->required()
                            ->rows(4),
                        Textarea::make('application_plan')
                            ->label('แนวทางการนำไปประยุกต์ใช้')
                            ->required()
                            ->rows(3),
                    ]),

                Section::make('เนื้อหาที่ร่างโดย AI')
                    ->columns(1)
                    ->collapsed()
                    ->visibleOn('edit')
                    ->components([
                        Textarea::make('ai_generated_content')
                            ->label('เนื้อหาที่ AI ร่างให้')
                            ->rows(10)
                            ->disabled()
                            ->dehydrated(false),
                        Textarea::make('ai_error_message')
                            ->label('ข้อความข้อผิดพลาดล่าสุด')
                            ->rows(2)
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($record) => filled($record?->ai_error_message)),
                    ]),
            ]);
    }
}
