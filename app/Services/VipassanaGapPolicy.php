<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * กฎการสมัครคอร์สวิปัสสนาที่แก่งคอย (ไม่แตะฐานข้อมูล)
 *
 * 1. ต้องเข้าอบรมคอร์สที่สมัครไว้ (ยื่นใบสมัคร / ยืนยันแล้ว และคอร์สยังไม่จบ) ให้เสร็จก่อน จึงจะสมัครคอร์สถัดไปได้
 * 2. คอร์สที่สมัครต้องห่างจากคอร์สที่เคยสมัคร/ผ่านการอบรม อย่างน้อย 4 คอร์สในระหว่างกัน
 */
final class VipassanaGapPolicy
{
    const LOCATION_ID = 1; // แก่งคอย
    const CATEGORY_IDS = [1, 3, 4, 8, 12, 15, 16];

    // เว้นอย่างน้อย 4 คอร์สในระหว่างกัน = ลำดับคอร์สต้องห่างกันอย่างน้อย 5
    const MIN_COURSES_BETWEEN = 4;

    const PARTICIPANT_ROLE = 'ผู้เข้าอบรม';
    const COURSE_STATE_CANCELLED = 'ยกเลิกคอร์ส';

    // สถานะใบสมัครที่นับในการเว้นระยะ
    const COUNTED_STATES = [
        CourseAutoConfirmService::STATE_PASSED,
        CourseAutoConfirmService::STATE_PENDING,
        CourseAutoConfirmService::STATE_CONFIRMED,
    ];

    // สถานะใบสมัครที่ยังต้องไปเข้าอบรม
    const UNATTENDED_STATES = [
        CourseAutoConfirmService::STATE_PENDING,
        CourseAutoConfirmService::STATE_CONFIRMED,
    ];

    public static function appliesTo(int $locationId, ?int $categoryId): bool
    {
        return $locationId === self::LOCATION_ID
            && $categoryId !== null
            && in_array($categoryId, self::CATEGORY_IDS, true);
    }

    /**
     * คอร์สที่สมัครไว้แล้วแต่ยังไม่ได้เข้าอบรม (คอร์สยังไม่จบ ณ วันนี้)
     *
     * @param array<int, array{course_id:int, state:string, date_end:Carbon}> $applied
     * @return int[]
     */
    public static function unattendedCourseIds(array $applied, int $targetCourseId, Carbon $today): array
    {
        $startOfToday = $today->copy()->startOfDay();
        $ids = [];

        foreach ($applied as $row) {
            if ($row['course_id'] === $targetCourseId) {
                continue;
            }
            if (!in_array($row['state'], self::UNATTENDED_STATES, true)) {
                continue;
            }
            if ($row['date_end']->copy()->startOfDay()->lt($startOfToday)) {
                continue;
            }
            $ids[] = $row['course_id'];
        }

        return $ids;
    }

    /**
     * คอร์สที่สมัครไว้ซึ่งอยู่ใกล้คอร์สที่จะสมัครเกินไป (มีคอร์สคั่นน้อยกว่า 4 คอร์ส)
     *
     * @param int[] $orderedCourseIds คอร์สทั้งหมดในช่วงเวลา เรียงตามวันเริ่ม
     * @param int[] $appliedCourseIds
     * @return int[]
     */
    public static function tooCloseCourseIds(array $orderedCourseIds, array $appliedCourseIds, int $targetCourseId): array
    {
        $positions = array_flip($orderedCourseIds);
        if (!isset($positions[$targetCourseId])) {
            return [];
        }

        $targetPosition = $positions[$targetCourseId];
        $minDistance = self::MIN_COURSES_BETWEEN + 1;

        return array_values(array_filter(
            $appliedCourseIds,
            fn (int $id) => $id !== $targetCourseId
                && isset($positions[$id])
                && abs($positions[$id] - $targetPosition) < $minDistance
        ));
    }
}
