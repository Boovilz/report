<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

/**
 * Model: User
 *
 * ผู้ใช้งานระบบ ครอบคลุมทั้งครูผู้เขียนรายงาน ผู้ตรวจสอบ/ผู้บริหาร และผู้ดูแลระบบ
 * บทบาท (role) ของผู้ใช้ถูกจัดการผ่าน spatie/laravel-permission (เมธอด hasRole/assignRole)
 * ทุกการเปลี่ยนแปลงข้อมูลสำคัญของผู้ใช้จะถูกบันทึกลง Activity Log โดยอัตโนมัติ
 *
 * @property int $id
 * @property string $name
 * @property string|null $employee_id
 * @property string|null $position
 * @property string|null $academic_standing
 * @property string $email
 * @property string|null $phone
 * @property int|null $school_id
 * @property bool $is_active
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use LogsActivity;
    use Notifiable;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'employee_id',
        'position',
        'academic_standing',
        'email',
        'phone',
        'school_id',
        'is_active',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * โรงเรียนที่ผู้ใช้งานสังกัดอยู่ในปัจจุบัน
     *
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * รายงานผลการอบรมทั้งหมดที่ผู้ใช้นี้เป็นผู้เขียน
     *
     * @return HasMany<TrainingReport, $this>
     */
    public function trainingReports(): HasMany
    {
        return $this->hasMany(TrainingReport::class);
    }

    /**
     * รายงานผลการอบรมทั้งหมดที่ผู้ใช้นี้เป็นผู้ตรวจสอบ/อนุมัติ
     *
     * @return HasMany<TrainingReport, $this>
     */
    public function reviewedTrainingReports(): HasMany
    {
        return $this->hasMany(TrainingReport::class, 'reviewed_by');
    }

    /**
     * กำหนดสิทธิ์การเข้าถึงแผงควบคุม Filament ของผู้ใช้แต่ละบทบาท
     * เฉพาะผู้ใช้ที่มีบทบาท admin หรือ reviewer และบัญชียังเปิดใช้งานอยู่เท่านั้นที่เข้าหน้าผู้ดูแลระบบได้
     * ส่วนครู (teacher) จะใช้งานผ่านหน้าเว็บ/แอปฝั่งผู้ใช้ทั่วไปหรือ REST API แทน
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->hasAnyRole([
            UserRole::Admin->value,
            UserRole::Reviewer->value,
        ]);
    }

    /**
     * กำหนดค่าการบันทึก Activity Log สำหรับ Model นี้
     * บันทึกเฉพาะฟิลด์ที่มีการเปลี่ยนแปลงจริง (logOnlyDirty) และข้ามการบันทึกเมื่อไม่มีการเปลี่ยนแปลง
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'employee_id', 'position', 'school_id', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user');
    }
}
