<?php

declare(strict_types=1);

namespace App\Filament\Resources\Schools\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Filament Schema: SchoolForm
 *
 * กำหนดฟอร์มเพิ่ม/แก้ไขข้อมูลโรงเรียน จัดกลุ่มฟิลด์เป็นหมวดหมู่ (Section) เพื่อให้อ่านง่าย
 * และตรวจสอบความถูกต้องของข้อมูลเบื้องต้นด้วยกฎ validation ระดับฟอร์ม (สอดคล้องกับ Migration)
 */
class SchoolForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ข้อมูลทั่วไป')
                    ->description('ข้อมูลพื้นฐานสำหรับระบุตัวตนของโรงเรียนในระบบ')
                    ->columns(2)
                    ->components([
                        TextInput::make('code')
                            ->label('รหัสโรงเรียน')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true),
                        TextInput::make('name')
                            ->label('ชื่อโรงเรียน')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(1),
                        TextInput::make('affiliation')
                            ->label('หน่วยงานต้นสังกัด')
                            ->placeholder('เช่น สพฐ., สช.')
                            ->maxLength(255),
                        TextInput::make('education_service_area')
                            ->label('เขตพื้นที่การศึกษา')
                            ->maxLength(255),
                        Toggle::make('is_active')
                            ->label('เปิดใช้งาน')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),

                Section::make('ที่อยู่และการติดต่อ')
                    ->columns(2)
                    ->components([
                        Textarea::make('address')
                            ->label('ที่อยู่')
                            ->columnSpanFull(),
                        TextInput::make('district')
                            ->label('อำเภอ/เขต')
                            ->maxLength(255),
                        TextInput::make('province')
                            ->label('จังหวัด')
                            ->maxLength(255),
                        TextInput::make('postal_code')
                            ->label('รหัสไปรษณีย์')
                            ->maxLength(10),
                        TextInput::make('phone')
                            ->label('เบอร์โทรศัพท์')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label('อีเมล')
                            ->email()
                            ->maxLength(255),
                    ]),
            ]);
    }
}
