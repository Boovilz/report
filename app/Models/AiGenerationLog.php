<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model: AiGenerationLog
 *
 * บันทึกประวัติทุกครั้งที่มีการเรียกใช้ OpenAI API เพื่อร่างเนื้อหารายงานผลการอบรม
 * ใช้เป็น audit trail ตรวจสอบย้อนหลัง และติดตามปริมาณ token/ค่าใช้จ่ายของแต่ละคำขอ
 *
 * @property int $id
 * @property int $training_report_id
 * @property int $requested_by
 * @property string $model
 * @property string $prompt
 * @property string|null $response
 * @property string $status
 * @property string|null $error_message
 * @property int|null $prompt_tokens
 * @property int|null $completion_tokens
 * @property int|null $total_tokens
 * @property int|null $duration_ms
 */
class AiGenerationLog extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'training_report_id',
        'requested_by',
        'model',
        'prompt',
        'response',
        'status',
        'error_message',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'duration_ms',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_tokens' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * รายงานผลการอบรมที่เกี่ยวข้องกับ log นี้
     *
     * @return BelongsTo<TrainingReport, $this>
     */
    public function trainingReport(): BelongsTo
    {
        return $this->belongsTo(TrainingReport::class);
    }

    /**
     * ผู้ที่สั่งให้ AI ร่างเนื้อหาในครั้งนี้
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
