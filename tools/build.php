#!/usr/bin/env php
<?php
/**
 * Build — Build extension packages and create registry index.json.
 *
 * Usage:
 *   php tools/build.php <extension-dir> [--output <path>]          # Build single extension
 *   php tools/build.php --all --base-url <url> --output <dir>      # Build all extensions + index.json
 *
 * Creates:
 *   Single mode: <output-dir>/<id>.zip
 *   All mode:    <output-dir>/packages/<id>/<id>-<version>.zip + <output-dir>/index.json
 */

declare(strict_types=1);

function createZip(string $sourceDir, string $zipPath): bool
{
    // Use command-line zip tool since ZipArchive extension may not be available
    $cmd = sprintf('cd %s && zip -r %s . -x "*/.git/*" "*/.DS_Store" 2>&1', escapeshellarg($sourceDir), escapeshellarg($zipPath));
    $output = [];
    $returnCode = 0;
    exec($cmd, $output, $returnCode);
    if ($returnCode !== 0) {
        error_log("zip command failed: " . implode("\n", $output));
    }
    return $returnCode === 0 && file_exists($zipPath);
}

$buildAll = false;
$extDir = null;
$output = null;
$baseUrl = null;
$coreDir = null;

$i = 1;
while ($i < count($argv)) {
    switch ($argv[$i]) {
        case '--all':
            $buildAll = true;
            $i++;
            break;
        case '--output':
            $output = $argv[$i + 1];
            $i += 2;
            break;
        case '--base-url':
            $baseUrl = $argv[$i + 1];
            $i += 2;
            break;
        case '--core-dir':
            $coreDir = $argv[$i + 1];
            $i += 2;
            break;
        default:
            if ($extDir === null) {
                $extDir = $argv[$i];
            }
            $i++;
    }
}

if (!$buildAll) {
    // Single extension mode (original behavior)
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

    if (!createZip($extDir, $zipPath)) {
        echo "Error: Could not create {$zipPath}\n";
        exit(1);
    }

    $hash = hash_file('sha256', $zipPath);
    $size = filesize($zipPath);
    echo "Built: {$zipPath}\n";
    echo "ID: {$extId}\n";
    echo "SHA-256: {$hash}\n";
    echo "Size: {$size}\n";
    echo "Run: php tools/sign.php {$zipPath}\n";

    exit(0);
}

// --all mode: build all extensions and create index.json
if ($output === null || $baseUrl === null) {
    echo "Usage: php tools/build.php --all --base-url <url> --output <dir>\n";
    exit(1);
}

$extensionsRoot = __DIR__ . '/../extensions';
if (!is_dir($extensionsRoot)) {
    echo "Error: Extensions directory not found: {$extensionsRoot}\n";
    exit(1);
}

// Load stability levels
$stabilityPath = __DIR__ . '/stability.json';
$stability = ['default' => 'placeholder', 'levels' => []];
if (is_file($stabilityPath)) {
    $stabilityData = json_decode(file_get_contents($stabilityPath), true);
    if (is_array($stabilityData)) {
        $stability['default'] = $stabilityData['default'] ?? 'placeholder';
        $stability['levels'] = $stabilityData['levels'] ?? [];
    }
}

$packagesDir = $output . '/packages';
if (!is_dir($packagesDir)) {
    mkdir($packagesDir, 0755, true);
}

$index = [
    'packages' => [],
    'flavors' => [],
    'generated' => date('c'),
    'base_url' => rtrim($baseUrl, '/'),
];

$vendors = scandir($extensionsRoot);
if ($vendors === false) {
    echo "Error: Could not read extensions directory\n";
    exit(1);
}

foreach ($vendors as $vendor) {
    if ($vendor === '.' || $vendor === '..') continue;

    $vendorPath = $extensionsRoot . '/' . $vendor;
    if (!is_dir($vendorPath)) continue;

    $items = scandir($vendorPath);
    if ($items === false) continue;

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;

        $itemPath = $vendorPath . '/' . $item;
        if (!is_dir($itemPath)) continue;

        $manifestPath = $itemPath . '/extension.json';
        if (!is_file($manifestPath)) continue;

        $manifest = json_decode(file_get_contents($manifestPath), true);
        if ($manifest === null || !isset($manifest['id'])) continue;

        $extId = $manifest['id'];
        $version = $manifest['version'] ?? '0.0.0';
        $type = $manifest['type'] ?? 'extension';

        // Create package directory (use vendor/name format for directory)
        $pkgDir = $packagesDir . '/' . $extId;
        if (!is_dir($pkgDir)) {
            mkdir($pkgDir, 0755, true);
        }

        // Build zip (use just the name part for the zip filename)
        $zipName = basename($extId) . '-' . $version . '.zip';
        $zipPath = $pkgDir . '/' . $zipName;
        if (!createZip($itemPath, $zipPath)) {
            echo "Error: Could not create {$zipPath}\n";
            exit(1);
        }

        $hash = hash_file('sha256', $zipPath);
        $size = filesize($zipPath);
        $downloadUrl = rtrim($baseUrl, '/') . '/packages/' . $extId . '/' . basename($zipPath);

        // Determine stability level
        $stabilityLevel = $stability['levels'][$extId] ?? $stability['default'];

        $packageEntry = [
            'id' => $extId,
            'type' => $type,
            'version' => $version,
            'sha256' => $hash,
            'size' => $size,
            'download_url' => $downloadUrl,
            'name' => $manifest['name'] ?? $extId,
            'description' => $manifest['description'] ?? '',
            'requires' => $manifest['requires'] ?? [],
            'dependencies' => $manifest['dependencies'] ?? [],
            'category' => $manifest['category'] ?? '',
            'icon' => $manifest['icon'] ?? '',
            'license' => $manifest['license'] ?? 'MIT',
            'stability' => $stabilityLevel,
        ];

        if ($type === 'flavor') {
            $index['flavors'][] = $packageEntry;
        }

        $index['packages'][] = $packageEntry;
        echo "Built: {$extId} v{$version} ({$hash})\n";
    }
}

// Core release (optional)
if ($coreDir !== null) {
    require_once __DIR__ . '/core-package.php';
    $index['core'] = build_core_package($coreDir, $output, $baseUrl);
}

// Write index.json
$indexPath = $output . '/index.json';
file_put_contents($indexPath, json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "\nIndex written: {$indexPath}\n";
echo "Total packages: " . count($index['packages']) . "\n";
echo "Total flavors: " . count($index['flavors']) . "\n";

exit(0);
