<?php

namespace Tests\Unit;

use App\Services\SmsSender;
use PHPUnit\Framework\TestCase;

class SmsSenderTest extends TestCase
{
    /**
     * @dataProvider phoneProvider
     */
    public function test_normalize_thai_mobile(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, (new SmsSender())->normalizeThaiMobile($input));
    }

    public function phoneProvider(): array
    {
        return [
            'with leading 0' => ['0625565246', '0625565246'],
            'with dashes' => ['062-556-5246', '0625565246'],
            'without leading 0 (9 digits)' => ['625565246', '0625565246'],
            'without leading 0, starts with 8' => ['812345678', '0812345678'],
            'without leading 0, starts with 9' => ['912345678', '0912345678'],
            '+66 prefix' => ['+66 62 556 5246', '0625565246'],
            '66 prefix' => ['66625565246', '0625565246'],
            '9 digits not a mobile prefix' => ['512345678', null],
            'landline with 0 (not mobile)' => ['021174063', null],
            'foreign number with +' => ['+612345678', null],
            'too short' => ['62556524', null],
            'empty' => ['', null],
            'null' => [null, null],
        ];
    }
}
