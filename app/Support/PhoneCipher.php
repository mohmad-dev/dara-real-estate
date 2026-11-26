<?php

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

final class PhoneCipher
{
    private const MOBILE = '/^1[0125]\d{8}$/';

    private const LANDLINE = '/^[2-9]\d{7,8}$/';

    /**
     * Normalize an Egyptian mobile or landline number to E.164 (+20...).
     *
     * @throws InvalidArgumentException
     */
    public static function normalize(string $raw): string
    {
        $converted = strtr($raw, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        $trimmed = trim($converted);
        $explicitInternational = str_starts_with($trimmed, '+') || str_starts_with($trimmed, '00');

        $digits = (string) preg_replace('/\D+/', '', $trimmed);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $national = substr($digits, 1);
        } elseif (str_starts_with($digits, '20')
            && ($explicitInternational || preg_match(self::MOBILE, substr($digits, 2)) === 1)) {
            $national = substr($digits, 2);
        } else {
            $national = '';
        }

        if (preg_match(self::MOBILE, $national) !== 1 && preg_match(self::LANDLINE, $national) !== 1) {
            throw new InvalidArgumentException('Invalid Egyptian phone number.');
        }

        return '+20'.$national;
    }

    /**
     * Keyed HMAC fingerprint for exact lookup and duplicate detection.
     *
     * @throws RuntimeException
     */
    public static function hash(string $raw): string
    {
        $key = (string) config('brokerage.phone_hmac_key', '');

        if ($key === '') {
            throw new RuntimeException('PHONE_HMAC_KEY is not configured.');
        }

        return hash_hmac('sha256', self::normalize($raw), $key);
    }

    /**
     * Masked representation for UI display only. Never write it to audit logs.
     */
    public static function mask(string $raw): string
    {
        $normalized = self::normalize($raw);
        $length = strlen($normalized);

        return substr($normalized, 0, 5).str_repeat('•', max($length - 8, 0)).substr($normalized, -3);
    }
}
