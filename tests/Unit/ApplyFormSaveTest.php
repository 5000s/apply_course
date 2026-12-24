<?php

namespace Tests\Unit;

use App\Http\Controllers\CourseApplyController;
use App\Models\Member;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * แบบฟอร์มเต็มของคอร์สที่แก่งคอยส่ง no_update=1 มาด้วย (การ์ดวิธีการเดินทาง)
 * - ผู้สมัครใหม่ (is_temp = 1): ต้องบันทึกข้อมูลทั้งหมดเสมอ
 * - สมาชิกเดิม: บันทึกเฉพาะข้อมูลติดต่อที่แก้ไขได้บนหน้า ไม่เอาค่าเริ่มต้นของช่องที่ซ่อนไว้ไปทับ
 * ใช้ sqlite ในหน่วยความจำเท่านั้น ไม่แตะฐานข้อมูลจริง
 */
class ApplyFormSaveTest extends TestCase
{
    private const HIDDEN_DEFAULTS = [
        'gender' => 'หญิง', 'buddhism' => 'ฆราวาส', 'birthdate' => '1977-01-01',
        'nationality' => 'ไทย', 'country' => 'Thailand',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'apply_form_test',
            'database.connections.apply_form_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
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
        // คอร์สเฉพาะชาวต่างชาติ + ชื่อไทย: directConfirm จบที่ redirect หลังบันทึกสมาชิก ไม่ส่งอีเมล/SMS
        DB::table('courses')->insert(['id' => 1, 'only_foreigner' => 1]);
    }

    private function createMember(array $attributes): Member
    {
        $id = DB::table('members')->insertGetId($attributes + ['name' => 'สมชาย', 'surname' => 'ใจดี', 'is_temp' => 0]);

        return Member::findOrFail($id);
    }

    private function submitTravelForm(Member $member, array $fields): Member
    {
        app(CourseApplyController::class)->directConfirm(
            new Request($fields + self::HIDDEN_DEFAULTS + ['full_form' => 1, 'no_update' => 1, 'phone_country_code' => '+66']),
            1,
            $member->id
        );

        return $member->fresh();
    }

    public function test_new_applicant_details_are_saved_when_the_travel_card_is_shown(): void
    {
        $member = $this->createMember(['is_temp' => 1, 'gender' => 'ชาย']);

        $saved = $this->submitTravelForm($member, [
            'gender' => 'ชาย', 'birthdate' => '1990-05-01', 'phone' => '0800000000', 'email' => 'new@example.test',
            'disease' => 'แพ้ยา', 'phone_emergency' => '0800000001',
        ]);

        $this->assertSame('0800000000', $saved->phone);
        $this->assertSame('new@example.test', $saved->email);
        $this->assertSame('แพ้ยา', $saved->medical_condition);
        $this->assertSame('0800000001', $saved->phone_emergency);
        $this->assertSame(0, (int) $saved->is_temp);
    }

    public function test_returning_member_contact_edit_is_saved(): void
    {
        $member = $this->createMember(['phone' => '0811111111', 'email' => 'old@example.test']);

        $saved = $this->submitTravelForm($member, ['phone' => '0822222222', 'email' => 'fresh@example.test']);

        $this->assertSame('0811111111 , 0822222222', $saved->phone);
        $this->assertSame('fresh@example.test', $saved->email);
    }

    public function test_unknown_member_gets_not_found_instead_of_a_crash(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        app(CourseApplyController::class)->directConfirm(new Request(['full_form' => 1, 'no_update' => 1]), 1, 999);
    }

    public function test_hidden_defaults_do_not_overwrite_a_returning_member(): void
    {
        $member = $this->createMember([
            'phone' => '0811111111', 'email' => 'old@example.test', 'gender' => 'ชาย', 'buddhism' => 'ภิกษุ',
            'birthdate' => null, 'nationality' => null, 'country' => null,
        ]);

        $saved = $this->submitTravelForm($member, ['phone' => '', 'email' => '']);

        $this->assertSame('ชาย', $saved->gender);
        $this->assertSame('ภิกษุ', $saved->buddhism);
        $this->assertNull($saved->birthdate);
        $this->assertNull($saved->nationality);
        $this->assertNull($saved->country);
        $this->assertSame('0811111111', $saved->phone);
        $this->assertSame('old@example.test', $saved->email);
    }
}
