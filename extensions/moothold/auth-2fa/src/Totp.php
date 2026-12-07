<?php

namespace Moothold\auth_2fa\Extension;

/** RFC 6238 TOTP (HMAC-SHA1, 30 s step) with RFC 4648 base32 secrets. */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function base32Encode(string $bin): string
    {
        $bits = '';
        for ($i = 0, $n = strlen($bin); $i < $n; $i++) { $bits .= str_pad(decbin(ord($bin[$i])), 8, '0', STR_PAD_LEFT); }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) { $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))]; }
        return $out;
    }

    public static function base32Decode(string $s): string
    {
        $s = strtoupper(str_replace([' ', '='], '', $s));
        $bits = '';
        for ($i = 0, $n = strlen($s); $i < $n; $i++) {
            $p = strpos(self::ALPHABET, $s[$i]);
            if ($p === false) { return ''; }
            $bits .= str_pad(decbin($p), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) { if (strlen($byte) === 8) { $out .= chr(bindec($byte)); } }
        return $out;
    }

    public static function generateSecret(): string { return self::base32Encode(random_bytes(20)); }

    private static function counterCode(string $key, int $counter, int $digits): string
    {
        $hash = hash_hmac('sha1', pack('J', $counter), $key, true);
        $o = ord($hash[19]) & 0x0f;
        $bin = ((ord($hash[$o]) & 0x7f) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
        return str_pad((string)($bin % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    public static function code(string $secret, ?int $time = null, int $step = 30, int $digits = 6): string
    {
        return self::counterCode(self::base32Decode($secret), intdiv($time ?? time(), $step), $digits);
    }

    /** Returns the matching counter (time step number) or null. Checks every offset without early exit. */
    public static function verify(string $secret, string $code, ?int $time = null, int $window = 1): ?int
    {
        $code = str_replace(' ', '', $code);
        if (!preg_match('/^[0-9]{6}$/', $code)) { return null; }
        $key = self::base32Decode($secret);
        if ($key === '') { return null; }
        $base = intdiv($time ?? time(), 30);
        $found = null;
        for ($off = -$window; $off <= $window; $off++) {
            if (hash_equals(self::counterCode($key, $base + $off, 6), $code)) { $found = $base + $off; }
        }
        return $found;
    }

    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($account) . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer);
    }
}
