<?php

namespace App\Support;

/** Time based one time codes (RFC 6238), as made by any authenticator app. */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD = 30;

    public static function newSecret(): string
    {
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public static function code(string $secret, ?int $time = null): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $key = implode('', array_map(fn ($byte) => chr(bindec($byte)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));

        $hash = hash_hmac('sha1', pack('J', intdiv($time ?? time(), self::PERIOD)), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** One step either side is accepted, for clocks that are a little off. */
    public static function verify(string $secret, string $code): bool
    {
        foreach ([0, -1, 1] as $step) {
            if (hash_equals(self::code($secret, time() + $step * self::PERIOD), $code)) {
                return true;
            }
        }

        return false;
    }
}
