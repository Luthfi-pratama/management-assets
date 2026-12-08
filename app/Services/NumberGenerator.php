<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Generates sequential monthly document numbers in `{PREFIX}/{YYYY}/{MM}/{0001}`
 * format, resetting each month and guarded against concurrent collisions.
 */
class NumberGenerator
{
    public function generate(
        string $prefix,
        string $table,
        string $column = 'number',
        ?CarbonInterface $date = null,
    ): string {
        $date ??= now('Asia/Jakarta');
        $year = $date->format('Y');
        $month = $date->format('m');
        $basePrefix = strtoupper($prefix)."/{$year}/{$month}/";
        $lockKey = 'doc-number:'.md5($table.'|'.$column.'|'.$basePrefix);

        return Cache::lock($lockKey, 10)->block(5, function () use ($table, $column, $basePrefix): string {
            return DB::transaction(function () use ($table, $column, $basePrefix): string {
                $existing = DB::table($table)
                    ->where($column, 'like', $basePrefix.'%')
                    ->pluck($column)
                    ->all();

                $maxSequence = 0;
                $prefixLength = strlen($basePrefix);

                foreach ($existing as $number) {
                    $suffix = substr((string) $number, $prefixLength);
                    if ($suffix !== '' && ctype_digit($suffix)) {
                        $seq = (int) $suffix;
                        if ($seq > $maxSequence) {
                            $maxSequence = $seq;
                        }
                    }
                }

                $next = $maxSequence + 1;

                do {
                    $candidate = $basePrefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                    $exists = DB::table($table)->where($column, $candidate)->exists();
                    if ($exists) {
                        $next++;
                    }
                } while ($exists);

                return $candidate;
            });
        });
    }
}
