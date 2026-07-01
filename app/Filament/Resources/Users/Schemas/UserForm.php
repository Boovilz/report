<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

/**
 * Filament Schema: UserForm
 *
 * กำหนดฟอร์มเพิ่ม/แก้ไขบัญชีผู้ใช้งาน แยกเป็นหมวดข้อมูลบัญชี ข้อมูลราชการ และบทบาท/สิทธิ์
 * รหัสผ่านจะถูกเข้ารหัส (hash) อัตโนมัติก่อนบันทึก และไม่บังคับกรอกซ้ำตอนแก้ไข (แก้ไขเฉพาะเมื่อกรอกใหม่)
 */
class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ข้อมูลบัญชีผู้ใช้')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('ชื่อ-นามสกุล')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('อีเมล')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('password')
                            ->label('รหัสผ่าน')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn ($state): bool => filled($state))
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->helperText('เว้นว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่านเดิม'),
                        Toggle::make('is_active')
                            ->label('เปิดใช้งานบัญชี')
                            ->default(true),
                    ]),

                Section::make('ข้อมูลราชการ')
                    ->columns(2)
                    ->components([
                        TextInput::make('employee_id')
                            ->label('เลขประจำตัวข้าราชการครู')
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TextInput::make('position')
                            ->label('ตำแหน่ง')
                            ->maxLength(255),
                        TextInput::make('academic_standing')
                            ->label('วิทยฐานะ')
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('เบอร์โทรศัพท์')
                            ->tel()
                            ->maxLength(30),
                        Select::make('school_id')
                            ->label('โรงเรียนที่สังกัด')
                            ->relationship('school', 'name')
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ]),

                Section::make('บทบาทและสิทธิ์การใช้งาน')
                    ->description('กำหนดบทบาทเพื่อควบคุมสิทธิ์การเข้าถึงเมนูและข้อมูลของผู้ใช้งานนี้')
                    ->components([
                        Select::make('roles')
                            ->label('บทบาท')
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable(),
                    ]),
            ]);
    }
}
