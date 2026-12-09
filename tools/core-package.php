<?php
/**
 * Build the core release package for the registry index.
 * Usage (from build.php): $index['core'] = build_core_package($coreDir, $output, $baseUrl);
 */
function build_core_package(string $coreDir, string $output, string $baseUrl): array
{
    $ver = trim((string)file_get_contents($coreDir . '/VERSION'));
    if ($ver === '') {
        fwrite(STDERR, "core VERSION missing\n");
        exit(1);
    }
    $dir = $output . '/core';
    @mkdir($dir, 0755, true);
    $tar = "$dir/moothold-$ver.tar";
    @unlink($tar);
    @unlink("$tar.gz");
    $phar = new PharData($tar);
    $top = "moothold-$ver";
    foreach (['app', 'public', 'bin', 'config', 'storage'] as $d) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$coreDir/$d", FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $phar->addFile($f->getPathname(), "$top/" . substr($f->getPathname(), strlen($coreDir) + 1));
            }
        }
    }
    foreach (['forum_routes.php', 'VERSION'] as $f) {
        $phar->addFile("$coreDir/$f", "$top/$f");
    }
    $phar->compress(Phar::GZ);
    unset($phar);
    @unlink($tar);
    $changelog = '';
    if (is_file("$coreDir/CHANGELOG.md")) {
        $parts = preg_split('/^## /m', (string)file_get_contents("$coreDir/CHANGELOG.md"));
        $changelog = trim($parts[1] ?? '');
    }
    echo "Core: moothold-$ver.tar.gz\n";
    return [
        'version' => $ver,
        'download' => rtrim($baseUrl, '/') . "/core/moothold-$ver.tar.gz",
        'sha256' => hash_file('sha256', "$tar.gz"),
        'changelog' => $changelog,
    ];
}
