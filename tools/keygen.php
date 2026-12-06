#!/usr/bin/env php
<?php
/**
 * Keygen — Generate RSA key pair for signing extensions.
 *
 * Usage: php tools/keygen.php [--output-dir <path>]
 *
 * Creates:
 *   private.pem  — Private key (do NOT commit)
 *   public.pem   — Public key (commit to registry)
 */

declare(strict_types=1);

$dir = __DIR__ . '/../keys';
$i = 1;
while ($i < count($argv)) {
    if ($argv[$i] === '--output-dir' && isset($argv[$i + 1])) {
        $dir = $argv[$i + 1];
        $i += 2;
    } else {
        $i++;
    }
}

if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$privateKeyPath = $dir . '/registry.key';
$publicKeyPath = $dir . '/registry.pub';

echo "Generating RSA-2048 key pair...\n";

$config = [
    'digest_alg' => 'sha256',
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
];

$resource = openssl_pkey_new($config);
if ($resource === false) {
    echo "Error: " . openssl_error_string() . "\n";
    exit(1);
}

// Save private key
openssl_pkey_export($resource, $privateKeyPem);
file_put_contents($privateKeyPath, $privateKeyPem);
chmod($privateKeyPath, 0600);

// Save public key
$publicKeyDetails = openssl_pkey_get_details($resource);
file_put_contents($publicKeyPath, $publicKeyDetails['key']);
chmod($publicKeyPath, 0644);

echo "Private key: {$privateKeyPath}\n";
echo "Public key:  {$publicKeyPath}\n";
echo "\n⚠  Do NOT commit registry.key to version control!\n";
echo "Commit registry.pub to the registry so the forum can verify signatures.\n";

exit(0);
