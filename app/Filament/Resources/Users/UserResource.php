<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Filament Resource: UserResource
 *
 * หน้าจอผู้ดูแลระบบสำหรับจัดการบัญชีผู้ใช้งานทั้งหมด (ครู, ผู้ตรวจสอบ, ผู้ดูแลระบบ)
 * รวมถึงการกำหนดบทบาท (role) ผ่าน spatie/laravel-permission และเปิด/ปิดใช้งานบัญชี
 * การตรวจสอบสิทธิ์เข้าถึงเมนูนี้ผูกกับ App\Policies\UserPolicy โดยอัตโนมัติ (เฉพาะผู้ดูแลระบบ)
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'ข้อมูลหลัก';

    protected static ?string $navigationLabel = 'ผู้ใช้งาน';

    protected static ?string $modelLabel = 'ผู้ใช้งาน';

    protected static ?string $pluralModelLabel = 'ผู้ใช้งาน';

    protected static ?int $navigationSort = 2;

    /**
     * ฟิลด์ที่ใช้ค้นหาแบบ global search ในแถบค้นหาด้านบนของแผงควบคุม
     *
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'employee_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
