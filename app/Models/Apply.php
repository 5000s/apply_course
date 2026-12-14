<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Apply extends Model
{
    use SoftDeletes;

    // เวลาที่ส่งแจ้งผู้สมัครสำเร็จ ({email|sms}_{apply|confirm|cancel|remind}_at) บันทึกโดย ApplyNotifier::markSent()
    public const SENT_EVENTS = ['apply', 'confirm', 'cancel', 'remind'];
    public const SENT_CHANNELS = ['email', 'sms'];

    protected $casts = [
        'email_apply_at' => 'datetime',
        'sms_apply_at' => 'datetime',
        'email_confirm_at' => 'datetime',
        'sms_confirm_at' => 'datetime',
        'email_cancel_at' => 'datetime',
        'sms_cancel_at' => 'datetime',
        'email_remind_at' => 'datetime',
        'sms_remind_at' => 'datetime',
    ];

    public static function sentColumn(string $channel, string $event): string
    {
        return "{$channel}_{$event}_at";
    }


    public function course(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Course::class, "course_id", "id");
    }

    public function member(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Member::class, "member_id", "id");
    }
}
