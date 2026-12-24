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

    public const VAN_YES = 'yes';
    public const VAN_NO = 'no';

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

    /** ขอไปรถตู้หรือไม่ — แบบฟอร์มสมัคร direct เคยบันทึกเป็น 1/0 ส่วนหน้าอื่นเป็น yes/no */
    public static function wantsVan($value): bool
    {
        return in_array(strtolower(trim((string) $value)), [self::VAN_YES, '1'], true);
    }

    public function getVanAttribute($value): ?string
    {
        return self::normalizeVan($value);
    }

    public function setVanAttribute($value): void
    {
        $this->attributes['van'] = self::normalizeVan($value);
    }

    private static function normalizeVan($value): ?string
    {
        if ($value === null) {
            return null;
        }

        return self::wantsVan($value) ? self::VAN_YES : self::VAN_NO;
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
