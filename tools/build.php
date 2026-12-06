#!/usr/bin/env php
<?php
/**
 * Build — Build an extension directory into a .zip package.
 *
 * Usage: php tools/build.php <extension-dir> [--output <path>]
 *
 * Creates a .zip containing all files in the extension directory.
 * Verifies extension.json is present.
 */

declare(strict_types=1);

$extDir = null;
$output = null;

$i = 1;
while ($i < count($argv)) {
    switch ($argv[$i]) {
        case '--output':
            $output = $argv[$i + 1];
            $i += 2;
            break;
        default:
            if ($extDir === null) {
                $extDir = $argv[$i];
            }
            $i++;
    }
}

if ($extDir === null || !is_dir($extDir)) {
    echo "Usage: php tools/build.php <extension-dir> [--output <path>]\n";
    exit(1);
}

$manifestPath = $extDir . '/extension.json';
if (!is_file($manifestPath)) {
    echo "Error: extension.json not found in {$extDir}\n";
    exit(1);
}

$manifest = json_decode(file_get_contents($manifestPath), true);
if ($manifest === null || !isset($manifest['id'])) {
    echo "Error: Invalid extension.json — missing 'id'\n";
    exit(1);
}

$extId = $manifest['id'];
$baseDir = dirname($extDir);
$zipPath = $output ?? $baseDir . "/{$extId}.zip";

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    echo "Error: Could not create {$zipPath}\n";
    exit(1);
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($extDir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);

foreach ($iterator as $file) {
    if ($file->isDir()) {
        continue;
    }
    $relativePath = str_replace($extDir . '/', '', $file->getPathname());
    $zip->addFile($file->getPathname(), $relativePath);
}

$zip->close();

$hash = hash_file('sha256', $zipPath);
echo "Built: {$zipPath}\n";
echo "ID: {$extId}\n";
echo "SHA-256: {$hash}\n";
echo "Run: php tools/sign.php {$zipPath}\n";

exit(0);
