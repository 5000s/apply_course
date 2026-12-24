<?php

namespace App\Services;

use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * ล้างสมาชิกชั่วคราว (is_temp = 1) ที่ระบบสร้างตอนกดสมัครที่หน้า direct แต่ผู้สมัครกรอกไม่จบ
 * ลบแบบ soft delete (is_delete = 1) เท่านั้น และเลือกเฉพาะที่ไม่มีใบสมัครเลย + สร้างมานานกว่า $days วัน
 */
class TempMemberPurger
{
    public const DEFAULT_DAYS = 7;
    public const UPDATED_BY = 'purge-temp';

    public static function cutoff(int $days, ?Carbon $now = null): Carbon
    {
        return ($now ?? Carbon::now())->copy()->subDays(max(1, $days));
    }

    public function candidates(int $days, ?Carbon $now = null): Builder
    {
        return Member::query()
            ->where('is_temp', 1)
            ->where(function ($q) {
                $q->whereNull('is_delete')->orWhere('is_delete', 0);
            })
            // created_at ว่าง = ไม่รู้อายุ ข้ามไว้ก่อน
            ->where('created_at', '<', self::cutoff($days, $now))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('applies')->whereColumn('applies.member_id', 'members.id');
            });
    }

    /** @return int จำนวนแถวที่ถูกลบ (หรือที่จะถูกลบ ถ้า $dryRun) */
    public function purge(int $days, bool $dryRun = true, ?Carbon $now = null): int
    {
        $query = $this->candidates($days, $now);

        if ($dryRun) {
            return $query->count();
        }

        return $query->update([
            'is_delete' => 1,
            'updated_by' => self::UPDATED_BY,
        ]);
    }

    /** ยกเลิกการลบ เฉพาะแถวที่คำสั่งนี้เป็นผู้ลบ (แถวที่แอดมินลบเองไม่ถูกแตะ) */
    public function restoreIfPurged(Member $member): void
    {
        if ((int) $member->is_delete !== 1 || $member->updated_by !== self::UPDATED_BY) {
            return;
        }

        $member->is_delete = 0;
        $member->updated_by = 'DIRECT-APPLY';
        $member->save();
    }
}
