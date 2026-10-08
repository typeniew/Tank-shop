<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../validators.php';

final class ValidatorsTest extends TestCase
{
    public function testPhoneEmailUserPass(): void   // UT-01..18
    {
        $this->assertTrue(validUsername('tiger_01'));  $this->assertTrue(validUsername('abc'));
        $this->assertFalse(validUsername('ab'));       $this->assertTrue(validUsername(str_repeat('a', 50)));
        $this->assertFalse(validUsername(str_repeat('a', 51))); $this->assertFalse(validUsername('ti ger!'));
        $this->assertTrue(validEmail('phu@gmail.com')); $this->assertFalse(validEmail('a@b')); $this->assertFalse(validEmail(''));
        $this->assertFalse(validPassword('12345'));    $this->assertTrue(validPassword('123456'));
        $this->assertTrue(validPassword(str_repeat('a', 72))); $this->assertFalse(validPassword(str_repeat('a', 73)));
        $this->assertTrue(validPhone('0912345678'));   $this->assertTrue(validPhone('+84912345678'));
        $this->assertFalse(validPhone('091234567'));   $this->assertFalse(validPhone('1912345678')); $this->assertFalse(validPhone('09123abcde'));
    }
    public function testLuhn(): void                 // UT-19..22
    {
        $this->assertTrue(luhnValid('4111 1111 1111 1111'));
        $this->assertFalse(luhnValid('4111111111111112'));
        $this->assertFalse(luhnValid('411111111111'));
        $this->assertFalse(luhnValid('abcd'));
    }
    public function testCardBrand(): void            // UT-23..26
    {
        $this->assertSame('Visa', cardBrand('4111111111111111'));
        $this->assertSame('Mastercard', cardBrand('5555555555554444'));
        $this->assertSame('Amex', cardBrand('378282246310005'));
        $this->assertSame('Khác', cardBrand('9111111111111111'));
    }
    public function testExpiry(): void               // UT-27..30
    {
        $now = mktime(0, 0, 0, 6, 15, 2026);
        $this->assertTrue(validExpiry('06/26', $now));  $this->assertFalse(validExpiry('05/26', $now));
        $this->assertFalse(validExpiry('13/28', $now)); $this->assertFalse(validExpiry('1228', $now));
    }
    public function testCvv(): void                  // UT-31..34
    {
        $this->assertTrue(validCvv('123'));  $this->assertFalse(validCvv('12'));
        $this->assertFalse(validCvv('1234')); $this->assertTrue(validCvv('1234', 'Amex'));
    }
    public function testMisc(): void                 // UT-35..42
    {
        $this->assertSame(1, clampQty(0));  $this->assertSame(99, clampQty(100)); $this->assertSame(5, clampQty('5'));
        $this->assertSame('1.924.000 VND', vnd(1924000));
        $this->assertSame('TK000012', orderCode(12));
        $this->assertSame('**** **** **** 1111', maskCard('4111 1111 1111 1111'));
        $this->assertSame(fakeQrSvg('A'), fakeQrSvg('A'));
        $this->assertNotSame(fakeQrSvg('A'), fakeQrSvg('B'));
    }
}
