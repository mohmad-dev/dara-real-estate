<?php

use App\Support\ArabicNormalizer;

it('normalizes alef, hamza, ta marbuta and alef maksura forms', function (): void {
    expect(ArabicNormalizer::normalize('أحمد إبراهيم آمنة'))->toBe('احمد ابراهيم امنه')
        ->and(ArabicNormalizer::normalize('مدرسة'))->toBe('مدرسه')
        ->and(ArabicNormalizer::normalize('مستشفى'))->toBe('مستشفي')
        ->and(ArabicNormalizer::normalize('مؤسسة رئيس'))->toBe('موسسه رييس');
});

it('strips tashkeel and tatweel', function (): void {
    expect(ArabicNormalizer::normalize('مُحَمَّد'))->toBe('محمد')
        ->and(ArabicNormalizer::normalize('الـــزهور'))->toBe('الزهور');
});

it('converts Arabic-Indic and Persian digits to ASCII', function (): void {
    expect(ArabicNormalizer::normalize('الدور ٣ شقة ١٢٠ متر'))->toBe('الدور 3 شقه 120 متر')
        ->and(ArabicNormalizer::normalize('۴۵۶'))->toBe('456');
});

it('collapses punctuation and whitespace', function (): void {
    expect(ArabicNormalizer::normalize('  بني   سويف،  الزهور!!  '))->toBe('بني سويف الزهور')
        ->and(ArabicNormalizer::normalize('Villa-Garden  ONE'))->toBe('villa garden one');
});

it('handles null and empty input', function (): void {
    expect(ArabicNormalizer::normalize(null))->toBe('')
        ->and(ArabicNormalizer::normalize(''))->toBe('')
        ->and(ArabicNormalizer::normalize('   '))->toBe('');
});
