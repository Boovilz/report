<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model: TrainingReportExport
 *
 * บันทึกประวัติการส่งออกรายงานผลการอบรมเป็นไฟล์ Word (.docx) หรือ PDF
 * แต่ละแถวแทนงานส่งออกหนึ่งครั้ง ประมวลผลผ่าน Laravel Queue (ExportTrainingReportJob)
 * เนื่องจากการสร้างเอกสารมีความหน่วง (I/O bound) จึงไม่เหมาะทำแบบ synchronous
 *
 * @property int $id
 * @property int $training_report_id
 * @property int $requested_by
 * @property ExportFormat $format
 * @property ExportStatus $status
 * @property string|null $file_path
 * @property string $disk
 */
class TrainingReportExport extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'training_report_id',
        'requested_by',
        'format',
        'status',
        'file_path',
        'disk',
        'file_size',
        'error_message',
        'completed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'format' => ExportFormat::class,
            'status' => ExportStatus::class,
            'file_size' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * รายงานผลการอบรมต้นทางที่ถูกส่งออก
     *
     * @return BelongsTo<TrainingReport, $this>
     */
    public function trainingReport(): BelongsTo
    {
        return $this->belongsTo(TrainingReport::class);
    }

    /**
     * ผู้สั่งส่งออกไฟล์
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
