<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_numbers_are_tidied_and_checked(string $typed, string $stored, bool $valid): void
    {
        $this->assertSame($stored, PhoneNumber::normalize($typed));
        $this->assertSame($valid, (bool) preg_match(PhoneNumber::PATTERN, $stored));
    }

    public static function numbers(): array
    {
        return [
            'mobile' => ['98123 45678', '9812345678', true],
            'mobile with country code' => ['+91 98123-45678', '9812345678', true],
            'landline' => ['022-12345678', '02212345678', true],
            'landline without the 0' => ['(22) 1234 5678', '02212345678', true],
            'landline with country code' => ['+91 22 12345678', '02212345678', true],
            'too short' => ['12345', '12345', false],
            'letters' => ['call me', 'callme', false],
        ];
    }
}
