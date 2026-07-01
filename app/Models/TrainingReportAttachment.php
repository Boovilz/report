<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Model: TrainingReportAttachment
 *
 * ไฟล์แนบประกอบรายงานผลการอบรม เช่น เกียรติบัตร ภาพถ่ายกิจกรรม เอกสารอ้างอิงอื่น ๆ
 * ไฟล์จริงถูกจัดเก็บผ่าน Laravel Filesystem โดยตารางนี้เก็บเฉพาะ metadata ของไฟล์
 *
 * @property int $id
 * @property int $training_report_id
 * @property int $uploaded_by
 * @property string $file_name
 * @property string $file_path
 * @property string $disk
 * @property string|null $mime_type
 * @property int $file_size
 */
class TrainingReportAttachment extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'training_report_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'disk',
        'mime_type',
        'file_size',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    /**
     * รายงานผลการอบรมที่ไฟล์นี้แนบอยู่ด้วย
     *
     * @return BelongsTo<TrainingReport, $this>
     */
    public function trainingReport(): BelongsTo
    {
        return $this->belongsTo(TrainingReport::class);
    }

    /**
     * ผู้อัปโหลดไฟล์แนบนี้
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * สร้าง URL ชั่วคราว/สาธารณะสำหรับดาวน์โหลดไฟล์นี้ตาม disk ที่จัดเก็บ
     */
    public function getDownloadUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->file_path);
    }
}
