<?php

namespace App\Services;

class ZatcaQr
{
    private static function tlv(int $tag, string $value): string
    {
        // strlen counts bytes, which is correct for Arabic UTF-8 text
        return chr($tag) . chr(strlen($value)) . $value;
    }

    public static function generate(
        string $sellerName,
        string $vatNumber,
        string $timestamp,
        string $total,
        string $vatAmount
    ): string {
        return base64_encode(
            self::tlv(1, $sellerName) .
            self::tlv(2, $vatNumber) .
            self::tlv(3, $timestamp) .
            self::tlv(4, $total) .
            self::tlv(5, $vatAmount)
        );
    }

    /**
     * Reverse of generate(): base64 text -> [tag => value], or null if invalid.
     */
    public static function decode(string $base64): ?array
    {
        $binary = base64_decode(trim($base64), true); // strict mode rejects bad characters

        if ($binary === false || $binary === '') {
            return null;
        }

        $fields = [];
        $length = strlen($binary);
        $i = 0;

        while ($i < $length) {
            if ($i + 2 > $length) {
                return null;
            }

            $tag = ord($binary[$i]);
            $valueLength = ord($binary[$i + 1]);
            $i += 2;

            if ($i + $valueLength > $length) {
                return null;
            }

            $fields[$tag] = mb_scrub(substr($binary, $i, $valueLength));
            $i += $valueLength;
        }

        return $fields;
    }
}