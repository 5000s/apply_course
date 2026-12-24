<?php

namespace Tests\Unit;

use App\Http\Controllers\CourseApplyController;
use App\Models\Member;
use App\Services\TempMemberPurger;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * ผู้สมัครที่แถวชั่วคราวถูก members:purge-temp ลบไปแล้ว กลับมาสมัครใหม่ ต้องไม่ค้างสถานะถูกลบ
 * (หน้ารายชื่อผู้สมัครของแอดมินซ่อนสมาชิกที่ is_delete = 1)
 * ใช้ sqlite ในหน่วยความจำเท่านั้น ไม่แตะฐานข้อมูลจริง
 */
class PurgedMemberReapplyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'purge_test',
            'database.connections.purge_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            foreach ([
                'gender', 'name', 'surname', 'birthdate', 'phone', 'phone_clean', 'phone_new', 'email', 'buddhism',
                'status', 'applycode', 'contact_via', 'line', 'nationality', 'province', 'country',
                'medical_condition', 'degree', 'organization', 'career', 'expertise', 'name_emergency',
                'surname_emergency', 'phone_emergency', 'relation_emergency', 'created_by', 'updated_by',
            ] as $column) {
                $table->string($column)->nullable();
            }
            $table->boolean('is_temp')->nullable();
            $table->boolean('is_delete')->nullable();
            $table->timestamps();
        });
        Schema::create('applies', function (Blueprint $table) {
            $table->id();
            $table->integer('member_id');
            $table->integer('course_id');
            $table->integer('cancel')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->integer('location_id')->nullable();
            $table->integer('category_id')->nullable();
            $table->boolean('only_foreigner')->nullable();
            $table->softDeletes();
        });
        foreach (['locations', 'course_categories'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->softDeletes();
            });
        }
    }

    private function tempMember(): Member
    {
        $member = $this->applyFirstStep();
        DB::table('members')->where('id', $member->id)->update(['created_at' => now()->subDays(30)]);

        return $member;
    }

    private function applyFirstStep(): Member
    {
        return app(CourseApplyController::class)
            ->createMember('ชาย', 'สมชาย', 'ใจดี', '1990-05-01', '0812345678', '', '1234', true);
    }

    // คอร์สเฉพาะชาวต่างชาติ + ชื่อไทย: directConfirm จบที่ redirect หลังบันทึกสมาชิก ไม่ส่งอีเมล/SMS
    private function submitFullForm(Member $member): void
    {
        DB::table('courses')->insertOrIgnore(['id' => 1, 'only_foreigner' => 1]);
        app(CourseApplyController::class)
            ->directConfirm(new Request(['full_form' => 1, 'phone' => '0812345678']), 1, $member->id);
    }

    public function test_purged_member_is_restored_when_applying_again(): void
    {
        $member = $this->tempMember();
        $this->assertSame(1, (new TempMemberPurger())->purge(7, false));
        $this->assertSame(1, (int) $member->fresh()->is_delete);

        $again = $this->applyFirstStep();
        $this->assertSame($member->id, $again->id, 'the purged row is reused, not duplicated');
        $this->submitFullForm($again);

        $this->assertSame(0, (int) $member->fresh()->is_delete);
        $this->assertSame(0, (int) $member->fresh()->is_temp);
    }

    public function test_member_deleted_by_an_admin_stays_deleted(): void
    {
        $member = $this->tempMember();
        DB::table('members')->where('id', $member->id)->update(['is_delete' => 1, 'updated_by' => 'admin']);

        $this->submitFullForm($member);

        $this->assertSame(1, (int) $member->fresh()->is_delete);
    }
}
