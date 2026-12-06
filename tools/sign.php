#!/usr/bin/env php
<?php
/**
 * Sign — Sign a built extension .zip file.
 *
 * Usage: php tools/sign.php <extension.zip> [--key-file <path>] [--output <path>]
 *
 * Produces:
 *   <output>.sig  — SHA-256 hash of the zip, signed with RSA
 *
 * The signature file contains:
 *   base64( RSA-SHA256( SHA-256( zip_contents ) ) )
 */

declare(strict_types=1);

$zipPath = null;
$keyFile = __DIR__ . '/../keys/private.pem';
$output = null;

$i = 1;
while ($i < count($argv)) {
    switch ($argv[$i]) {
        case '--key-file':
            $keyFile = $argv[$i + 1];
            $i += 2;
            break;
        case '--output':
            $output = $argv[$i + 1];
            $i += 2;
            break;
        default:
            if ($zipPath === null) {
                $zipPath = $argv[$i];
            }
            $i++;
    }
}

if ($zipPath === null || !is_file($zipPath)) {
    echo "Usage: php tools/sign.php <extension.zip> [--key-file <path>] [--output <path>]\n";
    exit(1);
}

$zipData = file_get_contents($zipPath);
if ($zipData === false) {
    echo "Error: Could not read {$zipPath}\n";
    exit(1);
}

if (!is_file($keyFile)) {
    echo "Error: Key file not found: {$keyFile}\n";
    exit(1);
}

$privateKeyPem = file_get_contents($keyFile);
$privateKey = openssl_pkey_get_private($privateKeyPem);
if ($privateKey === false) {
    echo "Error: Could not load private key: " . openssl_error_string() . "\n";
    exit(1);
}

$hash = hash('sha256', $zipData);
$signature = null;
$ok = openssl_sign($zipData, $signature, $privateKey, OPENSSL_ALGO_SHA256);
if (!$ok) {
    echo "Error: Signing failed: " . openssl_error_string() . "\n";
    exit(1);
}

$baseDir = dirname($zipPath);
$sigFile = $output !== null ? $output : $baseDir . '/' . basename($zipPath, '.zip') . '.sig';
file_put_contents($sigFile, $signature);

echo "Signed: {$zipPath}\n";
echo "SHA-256: {$hash}\n";
echo "Signature: {$sigFile}\n";

exit(0);
