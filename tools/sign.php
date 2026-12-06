#!/usr/bin/env php
<?php
/**
 * Sign — Sign a built extension .zip file OR index.json.
 *
 * Usage:
 *   php tools/sign.php <extension.zip> [--key-file <path>] [--output <path>]
 *   php tools/sign.php <index.json> [--key-file <path>] [--output <path>]
 *
 * Produces:
 *   <output>.sig  — SHA-256 hash of the file, signed with RSA
 *
 * The signature file contains:
 *   base64( RSA-SHA256( SHA-256( file_contents ) ) )
 */

declare(strict_types=1);

$filePath = null;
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
            if ($filePath === null) {
                $filePath = $argv[$i];
            }
            $i++;
    }
}

if ($filePath === null || !is_file($filePath)) {
    echo "Usage: php tools/sign.php <extension.zip|index.json> [--key-file <path>] [--output <path>]\n";
    exit(1);
}

$fileData = file_get_contents($filePath);
if ($fileData === false) {
    echo "Error: Could not read {$filePath}\n";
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

$hash = hash('sha256', $fileData);
$signature = null;
$ok = openssl_sign($fileData, $signature, $privateKey, OPENSSL_ALGO_SHA256);
if (!$ok) {
    echo "Error: Signing failed: " . openssl_error_string() . "\n";
    exit(1);
}

$baseDir = dirname($filePath);
$sigFile = $output !== null ? $output : $baseDir . '/' . basename($filePath) . '.sig';
file_put_contents($sigFile, $signature);

echo "Signed: {$filePath}\n";
echo "SHA-256: {$hash}\n";
echo "Signature: {$sigFile}\n";

exit(0);
