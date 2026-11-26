<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class PropertyCodeGenerator
{
    public static function next(string $prefix = 'BS'): string
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ["property_code_{$prefix}"]);

        $pattern = '^'.preg_quote($prefix, '/').'-(\d+)$';

        /** @var object{max_seq: int|string|null}|null $row */
        $row = DB::selectOne(
            'SELECT COALESCE(MAX(CAST(substring(code FROM ?) AS INTEGER)), 0) AS max_seq FROM properties WHERE code ~ ?',
            [$pattern, $pattern],
        );

        $next = (int) ($row->max_seq ?? 0) + 1;

        return sprintf('%s-%06d', $prefix, $next);
    }
}
