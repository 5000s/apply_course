<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * ค้นหาสมาชิกเพื่อเลือกมาสร้างผู้ใช้ (เมนูจัดการผู้ใช้)
 *
 * 1) เบอร์โทร: เทียบเฉพาะตัวเลข (ข้อมูลเก่าเก็บเบอร์แบบมีเว้นวรรค/ขีด เช่น "08 9451 2829")
 * 2) ตรงตัว: LIKE ชื่อ/นามสกุล/ชื่อเล่น/อีเมล (ตัดคำนำหน้าชื่อออกก่อน)
 * 3) ใกล้เคียง: similar_text แบบหน้าสมัคร direct (Member::findMatchingMember) เมื่อผลข้อ 2 ยังไม่ครบ
 */
class MemberSearch
{
    private const COLUMNS = ['id', 'name', 'surname', 'nickname', 'phone', 'email'];

    /**
     * @return Collection<int, Member>
     */
    public function search(string $search): Collection
    {
        $phone = MemberAccount::phoneDigits($search);
        if ($phone !== null) {
            return $this->byPhone($phone);
        }

        $words = array_map([MemberAccount::class, 'stripTitle'], MemberAccount::keywords($search));
        $exact = $this->byText($words);

        $remaining = MemberAccount::MAX_RESULTS - $exact->count();
        if ($remaining <= 0) {
            return $exact;
        }

        return $exact->concat($this->bySimilarity($words, $exact->pluck('id')->all(), $remaining))->values();
    }

    private function byPhone(string $digits): Collection
    {
        // 0894512829 → 894512829 เพื่อให้ตรงทั้ง "089..." และ "+66 89..."
        $needle = strlen($digits) >= 9 && $digits[0] === '0' ? substr($digits, 1) : $digits;
        $digitsOnly = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '.', ''), '+', ''), '(', ''), ')', '')";

        return $this->activeMembers()
            ->whereRaw("{$digitsOnly} LIKE ?", ['%' . $needle . '%'])
            ->orderBy('name')
            ->limit(MemberAccount::MAX_RESULTS)
            ->get();
    }

    /**
     * คำเดียว: ค้นทุกช่อง / หลายคำ: ทุกคำต้องตรงกับชื่อ นามสกุล หรือชื่อเล่น
     *
     * @param string[] $words
     */
    private function byText(array $words): Collection
    {
        $query = $this->activeMembers();

        if (count($words) === 1) {
            $like = '%' . $words[0] . '%';
            $query->where(function ($q) use ($like) {
                foreach (['name', 'surname', 'nickname', 'email', 'phone'] as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        } else {
            foreach ($words as $word) {
                $like = '%' . $word . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('surname', 'like', $like)
                        ->orWhere('nickname', 'like', $like);
                });
            }
        }

        return $this->orderByRelevance($query, $words)
            ->orderBy('name')->orderBy('surname')
            ->limit(MemberAccount::MAX_RESULTS)->get();
    }

    /**
     * ชื่อตรงทุกตัว → ชื่อเล่นตรง → ชื่อขึ้นต้นด้วยคำค้น → นามสกุลขึ้นต้นด้วยคำค้น → อื่น ๆ
     * (หลายคำ: คำแรกเทียบกับชื่อ คำที่สองเทียบกับนามสกุล)
     *
     * @param string[] $words
     */
    private function orderByRelevance(Builder $query, array $words): Builder
    {
        $first = $words[0];
        $second = $words[1] ?? $words[0];

        return $query->orderByRaw(
            'CASE WHEN name = ? THEN 0 WHEN nickname = ? THEN 1 WHEN name LIKE ? THEN 2 WHEN surname LIKE ? THEN 3 ELSE 4 END',
            [$first, $first, $first . '%', $second . '%']
        );
    }

    /**
     * ใกล้เคียงแบบหน้าสมัคร direct: ดึงผู้ที่ขึ้นต้นด้วยอักษรเดียวกันมาให้คะแนนด้วย similar_text
     *
     * @param string[] $words
     * @param int[] $excludeIds
     */
    private function bySimilarity(array $words, array $excludeIds, int $limit): Collection
    {
        $first = $words[0] ?? '';
        if (mb_strlen($first) < MemberAccount::FUZZY_MIN_WORD_LENGTH) {
            return collect();
        }

        $initial = mb_substr($first, 0, 1) . '%';
        $candidates = $this->activeMembers(['id', 'name', 'surname'])
            ->whereNotIn('id', $excludeIds)
            ->where(function ($q) use ($words, $initial) {
                $q->where('name', 'like', $initial);
                if (count($words) === 1) {
                    $q->orWhere('surname', 'like', $initial); // คำเดียวอาจเป็นนามสกุล
                }
            })
            ->get();

        $ranked = $candidates
            ->map(function (Member $member) use ($words) {
                $score = MemberAccount::fuzzyScore(MemberAccount::stripTitle((string) $member->name), $member->surname, $words);
                return $score === null ? null : ['id' => $member->id, 'score' => $score];
            })
            ->filter()
            ->sortByDesc('score')
            ->take($limit);

        if ($ranked->isEmpty()) {
            return collect();
        }

        $full = $this->activeMembers()->whereIn('id', $ranked->pluck('id'))->get()->keyBy('id');

        return $ranked->map(fn(array $hit) => $full->get($hit['id']))->filter()->values();
    }

    private function activeMembers(array $columns = self::COLUMNS): Builder
    {
        return Member::query()
            ->select($columns)
            ->excludeTemp()
            ->where(function ($q) {
                $q->whereNull('is_delete')->orWhere('is_delete', 0);
            });
    }
}
