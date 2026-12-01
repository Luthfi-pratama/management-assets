<?php

use App\Models\Asset;

test('app does not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->not->toBeUsed();

test('asset status column is only mutated inside AssetStatusService', function () {
    $appRoot = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'app';
    $allowedPath = realpath($appRoot.DIRECTORY_SEPARATOR.'Services'.DIRECTORY_SEPARATOR.'AssetStatusService.php');

    expect((new Asset)->getFillable())->not->toContain('status');

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appRoot));
    $violations = [];

    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        if ($file->getRealPath() === $allowedPath) {
            continue;
        }

        $content = file_get_contents($file->getRealPath());
        if ($content === false) {
            continue;
        }

        // Flag any direct Asset::create / ->update / ->forceFill assigning the 'status' column.
        $callsAsset = str_contains($content, 'Asset::') || str_contains($content, '->asset') || str_contains($content, '$asset->');
        if ($callsAsset && preg_match("/['\"]status['\"]\s*=>/", $content) === 1) {
            // Confirm it's actually near an Asset mutation rather than an unrelated array like AssetImport
            if (preg_match('/(Asset::query\(\)->create|Asset::create|\$asset->(?:update|forceFill))\s*\([^;]*[\'"]status[\'"]\s*=>/s', $content) === 1) {
                $violations[] = $file->getRealPath();
            }
        }
    }

    expect($violations)->toBe([]);
});
