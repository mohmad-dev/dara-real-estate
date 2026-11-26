<?php

use App\Support\PhoneCipher;
use Tests\TestCase;

uses(TestCase::class);

it('normalizes Egyptian mobile numbers from every common format', function (string $raw): void {
    expect(PhoneCipher::normalize($raw))->toBe('+201012345678');
})->with([
    'local' => '01012345678',
    'spaces' => '010 1234 5678',
    'dashes' => '010-1234-5678',
    'plus' => '+201012345678',
    'plus spaced' => '+20 10 1234 5678',
    'double zero' => '00201012345678',
    'bare country code' => '201012345678',
    'arabic digits' => '٠١٠١٢٣٤٥٦٧٨',
    'parentheses' => '(010) 1234-5678',
]);

it('normalizes other mobile prefixes and landlines', function (): void {
    expect(PhoneCipher::normalize('01155551234'))->toBe('+201155551234')
        ->and(PhoneCipher::normalize('01255551234'))->toBe('+201255551234')
        ->and(PhoneCipher::normalize('01555551234'))->toBe('+201555551234')
        ->and(PhoneCipher::normalize('0822345678'))->toBe('+20822345678')
        ->and(PhoneCipher::normalize('+20 82 2345678'))->toBe('+20822345678')
        ->and(PhoneCipher::normalize('0212345678'))->toBe('+20212345678');
});

it('rejects invalid numbers', function (string $raw): void {
    expect(fn () => PhoneCipher::normalize($raw))->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => '',
    'letters' => 'abc',
    'too short' => '0101234',
    'unknown mobile prefix' => '01312345678',
    'too long' => '010123456789',
    'foreign' => '+15551234567',
]);

it('produces the same keyed hash regardless of formatting', function (): void {
    $hash = PhoneCipher::hash('01012345678');

    expect($hash)->toHaveLength(64)
        ->and(PhoneCipher::hash('+20 10 1234 5678'))->toBe($hash)
        ->and(PhoneCipher::hash('٠١٠١٢٣٤٥٦٧٨'))->toBe($hash)
        ->and(PhoneCipher::hash('01112345678'))->not->toBe($hash);
});

it('uses the configured key for the HMAC', function (): void {
    $first = PhoneCipher::hash('01012345678');

    config(['brokerage.phone_hmac_key' => 'another-secret-key']);

    expect(PhoneCipher::hash('01012345678'))->not->toBe($first)
        ->and(PhoneCipher::hash('01012345678'))->toBe(hash_hmac('sha256', '+201012345678', 'another-secret-key'));
});

it('fails loudly when the HMAC key is missing', function (): void {
    config(['brokerage.phone_hmac_key' => '']);

    expect(fn () => PhoneCipher::hash('01012345678'))->toThrow(RuntimeException::class);
});

it('masks the middle digits for display', function (): void {
    $masked = PhoneCipher::mask('01012345678');

    expect($masked)->toStartWith('+2010')
        ->and($masked)->toEndWith('678')
        ->and($masked)->not->toContain('12345')
        ->and(mb_strlen($masked))->toBe(13);
});
