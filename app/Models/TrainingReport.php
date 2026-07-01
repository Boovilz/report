<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiGenerationStatus;
use App\Enums\TrainingReportStatus;
use App\Enums\TrainingType;
use Database\Factories\TrainingReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model: TrainingReport
 *
 * ตารางหลักของระบบ แทน "รายงานผลการเข้ารับการอบรม" หนึ่งฉบับของครูหนึ่งคน
 * ครอบคลุมตั้งแต่ข้อมูลหลักสูตร เนื้อหาที่ครูกรอกเอง เนื้อหาที่ AI ร่างให้
 * ไปจนถึงสถานะการตรวจสอบ/อนุมัติโดยผู้บริหาร (Approval Workflow)
 *
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property int|null $school_id
 * @property string $course_title
 * @property string $organizer
 * @property TrainingType $training_type
 * @property \Illuminate\Support\Carbon $start_date
 * @property \Illuminate\Support\Carbon $end_date
 * @property float $total_hours
 * @property string $objectives
 * @property string $content_summary
 * @property string $knowledge_gained
 * @property string $application_plan
 * @property string|null $ai_generated_content
 * @property AiGenerationStatus $ai_status
 * @property TrainingReportStatus $status
 * @property int|null $reviewed_by
 */
class TrainingReport extends Model
{
    /** @use HasFactory<TrainingReportFactory> */
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'school_id',
        'course_title',
        'organizer',
        'training_type',
        'location',
        'start_date',
        'end_date',
        'total_hours',
        'objectives',
        'content_summary',
        'knowledge_gained',
        'application_plan',
        'ai_generated_content',
        'ai_status',
        'ai_generated_at',
        'ai_error_message',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'training_type' => TrainingType::class,
            'ai_status' => AiGenerationStatus::class,
            'status' => TrainingReportStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'total_hours' => 'decimal:2',
            'ai_generated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Boot hook ของ Model: สร้างค่า UUID อัตโนมัติเมื่อสร้างรายงานใหม่
     * เพื่อให้มีรหัสอ้างอิงสาธารณะที่ไม่เปิดเผยลำดับ id จริงในฐานข้อมูล
     */
    protected static function booted(): void
    {
        static::creating(function (self $trainingReport): void {
            if (empty($trainingReport->uuid)) {
                $trainingReport->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * ครูผู้เขียน/เจ้าของรายงาน
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * โรงเรียนต้นสังกัด ณ วันที่สร้างรายงาน
     *
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * ผู้ตรวจสอบ/อนุมัติรายงานฉบับนี้
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * ไฟล์แนบทั้งหมดที่ประกอบรายงานฉบับนี้ เช่น เกียรติบัตร ภาพถ่ายกิจกรรม
     *
     * @return HasMany<TrainingReportAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TrainingReportAttachment::class);
    }

    /**
     * ประวัติการส่งออกไฟล์ (Word/PDF) ทั้งหมดของรายงานฉบับนี้
     *
     * @return HasMany<TrainingReportExport, $this>
     */
    public function exports(): HasMany
    {
        return $this->hasMany(TrainingReportExport::class);
    }

    /**
     * ประวัติการเรียกใช้ AI เพื่อร่างเนื้อหาของรายงานฉบับนี้ทั้งหมด
     *
     * @return HasMany<AiGenerationLog, $this>
     */
    public function aiGenerationLogs(): HasMany
    {
        return $this->hasMany(AiGenerationLog::class);
    }

    /**
     * ตรวจสอบว่ารายงานฉบับนี้แก้ไขเนื้อหาได้หรือไม่ตามสถานะปัจจุบัน
     */
    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    /**
     * กำหนดค่าการบันทึก Activity Log สำหรับ Model นี้
     * บันทึกเฉพาะการเปลี่ยนแปลงสถานะและข้อมูลสำคัญ เพื่อใช้ตรวจสอบย้อนหลัง (audit trail)
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'course_title',
                'status',
                'ai_status',
                'reviewed_by',
                'rejection_reason',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('training_report');
    }
}
