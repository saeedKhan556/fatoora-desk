<?php

namespace Tests\Unit;

use App\Services\ZatcaQr;
use PHPUnit\Framework\TestCase;

class ZatcaQrTest extends TestCase
{
    public function test_tlv_bytes_are_tag_then_length_then_value(): void
    {
        $qr = ZatcaQr::generate('A', 'B', 'C', 'D', 'E');

        $this->assertSame('010141020142030143040144050145', bin2hex(base64_decode($qr)));
    }

    public function test_round_trip_with_arabic_seller_name(): void
    {
        $qr = ZatcaQr::generate('شركة النور التجارية', '300000000000003', '2026-12-08T10:30:00Z', '115.00', '15.00');

        $this->assertSame([
            1 => 'شركة النور التجارية',
            2 => '300000000000003',
            3 => '2026-12-08T10:30:00Z',
            4 => '115.00',
            5 => '15.00',
        ], ZatcaQr::decode($qr));
    }

    public function test_length_byte_counts_bytes_not_characters(): void
    {
        $arabic = 'شركة'; // 4 characters, 8 bytes in UTF-8
        $binary = base64_decode(ZatcaQr::generate($arabic, '1', '2', '3', '4'));

        $this->assertSame(8, ord($binary[1]));
    }

    public function test_invalid_input_returns_null(): void
    {
        $this->assertNull(ZatcaQr::decode('!!!not-base64'));
        $this->assertNull(ZatcaQr::decode(base64_encode("\x01\x09abc"))); // length says 9, only 3 bytes follow
        $this->assertNull(ZatcaQr::decode(''));
    }
}