<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model: School
 *
 * โรงเรียน/สถานศึกษาต้นสังกัดของผู้ใช้งาน (ครู) เป็นข้อมูลหลัก (master data)
 * ที่ถูกอ้างอิงทั้งจากตาราง users (โรงเรียนปัจจุบัน) และ training_reports
 * (โรงเรียน ณ วันที่สร้างรายงาน เพื่อรักษาความถูกต้องทางประวัติศาสตร์)
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $affiliation
 * @property bool $is_active
 */
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'affiliation',
        'education_service_area',
        'address',
        'district',
        'province',
        'postal_code',
        'phone',
        'email',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * ผู้ใช้งาน (ครู) ทั้งหมดที่สังกัดโรงเรียนนี้ในปัจจุบัน
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * รายงานผลการอบรมทั้งหมดที่ระบุโรงเรียนนี้เป็นต้นสังกัด
     *
     * @return HasMany<TrainingReport, $this>
     */
    public function trainingReports(): HasMany
    {
        return $this->hasMany(TrainingReport::class);
    }

    /**
     * กำหนดค่าการบันทึก Activity Log สำหรับ Model นี้
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'affiliation', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('school');
    }
}
