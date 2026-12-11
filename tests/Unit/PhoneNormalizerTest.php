<?php

namespace Tests\Unit;

use App\Support\PhoneNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNormalizerTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'local 05' => ['0551234567', '+966551234567'],
            'no zero' => ['551234567', '+966551234567'],
            'spaces and dashes' => ['055 123-4567', '+966551234567'],
            'already intl' => ['+966 55 123 4567', '+966551234567'],
            '00 prefix egypt' => ['00201001234567', '+201001234567'],
            'arabic-indic digits' => ['٠٥٥١٢٣٤٥٦٧', '+966551234567'],
            'persian digits' => ['۰۵۵۱۲۳۴۵۶۷', '+966551234567'],
            'saudi landline' => ['0451234567', null],
            'saudi +966 landline' => ['+966112345678', null],
            'too short' => ['+12345', null],
            'too long' => ['+1234567890123456', null],
            'letters' => ['abc', null],
            'empty' => ['', null],
            'unknown local' => ['12345678', null],
        ];
    }

    #[DataProvider('cases')]
    public function test_normalize(string $in, ?string $out): void
    {
        $this->assertSame($out, PhoneNormalizer::normalize($in));
    }
}
