<?php

namespace Tests\Unit;

use App\Models\Apply;
use App\Services\NewStudentReport;
use Tests\TestCase;

/** applies.van: ฟอร์มสมัคร direct ส่ง 1/0 ส่วนหน้าอื่นใช้ yes/no — ต้องได้ผลเดียวกันทุกหน้า */
class ApplyVanTest extends TestCase
{
    /** @return array<string, array{0: mixed, 1: bool}> */
    public function vanValues(): array
    {
        return [
            'yes' => ['yes', true],
            'form value 1' => ['1', true],
            'integer 1' => [1, true],
            'no' => ['no', false],
            'form value 0' => ['0', false],
            'integer 0' => [0, false],
            'empty' => ['', false],
            'null' => [null, false],
            'unknown' => ['maybe', false],
        ];
    }

    /** @dataProvider vanValues */
    public function test_wants_van_reads_every_stored_format($stored, bool $expected): void
    {
        $this->assertSame($expected, Apply::wantsVan($stored));
        $this->assertSame($expected ? 'รถตู้' : 'เดินทางเอง', NewStudentReport::travelLabel($stored === null ? null : (string) $stored));
    }

    public function test_form_values_are_stored_as_yes_or_no(): void
    {
        foreach (['1' => 'yes', 'yes' => 'yes', '0' => 'no', 'no' => 'no'] as $input => $stored) {
            $apply = new Apply();
            $apply->van = $input;

            $this->assertSame($stored, $apply->getAttributes()['van']);
        }
    }

    public function test_rows_saved_earlier_as_1_or_0_read_as_yes_or_no(): void
    {
        $this->assertSame('yes', (new Apply())->setRawAttributes(['van' => '1'])->van);
        $this->assertSame('no', (new Apply())->setRawAttributes(['van' => '0'])->van);
        $this->assertNull((new Apply())->setRawAttributes(['van' => null])->van);
    }
}
