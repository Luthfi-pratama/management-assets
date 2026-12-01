<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Support\Settings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Generates unique inventory codes based on configurable settings format
 * (e.g. `{CAT}-{YYYY}-{SEQ:5}`) and category prefix (`MED`/`NMD`/`FAS`).
 */
class InventoryCodeGenerator
{
    /**
     * Generate a concurrency-safe unique inventory code.
     *
     * @param  array<string, bool>  $reservedCodes  Optional in-memory set of codes already assigned in the same batch.
     */
    public function generate(AssetCategory $category, ?CarbonInterface $date = null, array $reservedCodes = []): string
    {
        $date ??= now('Asia/Jakarta');
        $format = (string) Settings::get('asset.inventory_code_format');

        if ($format === '') {
            $format = '{CAT}-{YYYY}-{SEQ:5}';
        }

        $basePattern = str_replace(
            ['{CAT}', '{YYYY}', '{YY}', '{MM}'],
            [
                strtoupper($category->inventory_prefix),
                $date->format('Y'),
                $date->format('y'),
                $date->format('m'),
            ],
            $format,
        );

        $digits = 5;
        $seqPlaceholder = '{SEQ:5}';

        if (preg_match('/\{SEQ(?::(\d+))?\}/', $basePattern, $matches) === 1) {
            $seqPlaceholder = $matches[0];
            $digits = isset($matches[1]) ? max(1, (int) $matches[1]) : 5;
        } else {
            $basePattern .= '-{SEQ:5}';
            $seqPlaceholder = '{SEQ:5}';
        }

        [$prefix, $suffix] = explode($seqPlaceholder, $basePattern, 2);
        $lockKey = 'inventory-code:'.md5($prefix.'|'.$suffix);

        return Cache::lock($lockKey, 10)->block(5, function () use ($prefix, $suffix, $digits, $reservedCodes): string {
            return DB::transaction(function () use ($prefix, $suffix, $digits, $reservedCodes): string {
                $likePattern = $this->escapeLike($prefix).'%'.$this->escapeLike($suffix);

                $existingCodes = Asset::query()
                    ->where('inventory_code', 'like', $likePattern)
                    ->pluck('inventory_code')
                    ->all();

                $maxSequence = 0;

                foreach (array_merge($existingCodes, array_keys($reservedCodes)) as $code) {
                    $sequence = $this->extractSequence($code, $prefix, $suffix);
                    if ($sequence !== null && $sequence > $maxSequence) {
                        $maxSequence = $sequence;
                    }
                }

                $next = $maxSequence + 1;

                do {
                    $candidate = $prefix.str_pad((string) $next, $digits, '0', STR_PAD_LEFT).$suffix;
                    $exists = isset($reservedCodes[$candidate])
                        || Asset::query()->where('inventory_code', $candidate)->exists();

                    if ($exists) {
                        $next++;
                    }
                } while ($exists);

                return $candidate;
            });
        });
    }

    private function extractSequence(string $code, string $prefix, string $suffix): ?int
    {
        if ($prefix !== '' && ! str_starts_with($code, $prefix)) {
            return null;
        }

        if ($suffix !== '' && ! str_ends_with($code, $suffix)) {
            return null;
        }

        $middle = substr($code, strlen($prefix), $suffix === '' ? null : -strlen($suffix));

        if ($middle === '' || ! ctype_digit($middle)) {
            return null;
        }

        return (int) $middle;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
