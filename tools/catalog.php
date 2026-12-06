<?php
/**
 * Catalog — render the registry index as a human-readable HTML page (served next to index.json on GitHub Pages).
 *
 * Usage:
 *   php tools/catalog.php dist/index.json --stability tools/stability.json \
 *       --registry-url https://syntax-xxx.github.io/moothold-extensions --pubkey keys/registry.pub --output dist/index.html
 *
 * Everything the page needs (fonts, CSS) is written next to it under assets/; it loads nothing from other hosts.
 */
declare(strict_types=1);

$args = $argv;
array_shift($args);
$indexFile = null;
$opt = ['stability' => null, 'registry-url' => '', 'pubkey' => null, 'output' => null];
for ($i = 0; $i < count($args); $i++) {
    if (str_starts_with($args[$i], '--')) {
        $k = substr($args[$i], 2);
        if (!array_key_exists($k, $opt) || !isset($args[$i + 1])) {
            fwrite(STDERR, "unknown or incomplete option: {$args[$i]}\n");
            exit(2);
        }
        $opt[$k] = $args[++$i];
    } else {
        $indexFile = $args[$i];
    }
}
if (!$indexFile || !$opt['output']) {
    fwrite(STDERR, "usage: php tools/catalog.php <index.json> --output <index.html> [--stability F] [--registry-url U] [--pubkey F]\n");
    exit(2);
}

$index = json_decode((string)file_get_contents($indexFile), true);
if (!is_array($index)) {
    fwrite(STDERR, "cannot read $indexFile\n");
    exit(1);
}
$stability = $opt['stability'] && is_file($opt['stability'])
    ? (json_decode((string)file_get_contents($opt['stability']), true) ?? []) : [];
$levels = $stability['levels'] ?? [];
$default = $stability['default'] ?? 'placeholder';

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
$t = function ($v, string $lang = 'en'): string {
    if (is_array($v)) {
        return (string)($v[$lang] ?? $v['en'] ?? reset($v) ?? '');
    }
    return (string)$v;
};
$fmtSize = fn(int $b) => $b >= 1024 * 1024 ? round($b / 1048576, 1) . ' MB' : max(1, (int)round($b / 1024)) . ' KB';

$labels = [
    'stable'      => ['Stable', 'Ready for production use.'],
    'beta'        => ['Beta', 'Works and is tested, but may still change.'],
    'preview'     => ['Preview', 'Installable; only part of the planned features exist.'],
    'placeholder' => ['Placeholder', 'Skeleton only. Installs, but does nothing useful yet.'],
];

// flavors can appear in both lists of the index: keep one entry per id
$all = [];
foreach (array_merge($index['flavors'] ?? [], $index['packages'] ?? []) as $p) {
    $all[$p['id']] ??= $p;
}
$groups = ['flavor' => [], 'extension' => [], 'theme' => [], 'language' => []];
foreach ($all as $p) {
    $type = $p['type'] ?? 'extension';
    if ($type === 'extension' && str_starts_with($p['id'], 'moothold/lang-')) {
        $type = 'language';
    }
    $groups[$type][] = $p;
}
foreach ($groups as &$g) {
    usort($g, fn($a, $b) => strcmp($t($a['name']), $t($b['name'])));
}
unset($g);
$titles = [
    'flavor'    => ['Flavors', 'A starting configuration: a set of extensions chosen during installation.'],
    'extension' => ['Extensions', 'Features you can add to any Moothold forum.'],
    'theme'     => ['Themes', 'Alternative looks. Themes only change appearance.'],
    'language'  => ['Language packs', 'Additional interface languages.'],
];

$counts = array_count_values(array_map(fn($p) => $levels[$p['id']] ?? $default, array_values($all)));
$total = array_sum($counts);
$ready = $total - ($counts['placeholder'] ?? 0);

$fingerprint = '';
if ($opt['pubkey'] && is_file($opt['pubkey'])) {
    $pem = (string)file_get_contents($opt['pubkey']);
    $der = base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $pem));
    $fingerprint = implode(':', str_split(strtoupper(substr(hash('sha256', $der), 0, 32)), 4));
}
$base = rtrim($opt['registry-url'] ?: ($index['base_url'] ?? ''), '/');
$generated = $index['generated'] ?? gmdate('c');

ob_start();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Moothold extension registry</title>
<meta name="description" content="Official extensions, themes, flavors and language packs for the Moothold forum.">
<link rel="stylesheet" href="assets/catalog.css">
</head>
<body>
<header class="top">
  <div class="wrap top-inner">
    <a class="brand" href="./">Moothold <span>registry</span></a>
    <nav aria-label="Project">
      <a href="https://github.com/Syntax-XXX/moothold">Forum</a>
      <a href="https://syntax-xxx.github.io/moothold/">Docs</a>
      <a href="https://github.com/Syntax-XXX/moothold-extensions">Source</a>
    </nav>
  </div>
</header>
<main class="wrap">
  <section class="intro">
    <h1>Extensions for Moothold</h1>
    <p class="lede">Everything listed here can be installed from your forum's admin area or with
      <code>php bin/moothold ext install &lt;id&gt;</code>. Every package is checked against a SHA-256 hash, and the
      list itself is signed, so a tampered download is refused.</p>
    <p class="notice"><strong>Early beta.</strong> <?= $h($ready) ?> of <?= $h($total) ?> packages do something today (marked
      Stable, Beta or Preview); the rest are placeholders that install but do nothing yet. The status of each package is shown below.</p>
  </section>

  <nav class="jump" aria-label="Sections">
<?php foreach ($titles as $k => [$title]): if (!$groups[$k]) continue; ?>
    <a href="#<?= $h($k) ?>"><?= $h($title) ?> <span><?= count($groups[$k]) ?></span></a>
<?php endforeach; ?>
    <a href="#use">Use this registry</a>
  </nav>

<?php foreach ($titles as $k => [$title, $sub]): if (!$groups[$k]) continue; ?>
  <section id="<?= $h($k) ?>" class="group">
    <h2><?= $h($title) ?></h2>
    <p class="sub"><?= $h($sub) ?></p>
    <ul class="list">
<?php foreach ($groups[$k] as $p):
        $lvl = $levels[$p['id']] ?? $default;
        $desc = $t($p['description'] ?? '');
        $deps = array_keys(array_filter((array)($p['dependencies'] ?? []), fn($v, $key) => is_string($key), ARRAY_FILTER_USE_BOTH));
        $url = (string)($p['download_url'] ?? '');
        $rel = $base && str_starts_with($url, $base . '/') ? substr($url, strlen($base) + 1) : $url;
?>
      <li class="item">
        <div class="item-main">
          <h3><?= $h($t($p['name'] ?? $p['id'])) ?> <span class="status s-<?= $h($lvl) ?>" title="<?= $h($labels[$lvl][1] ?? '') ?>"><?= $h($labels[$lvl][0] ?? $lvl) ?></span></h3>
          <p class="id"><code><?= $h($p['id']) ?></code></p>
<?php if ($desc !== ''): ?>
          <p class="desc"><?= $h($desc) ?></p>
<?php endif; ?>
<?php if ($deps): ?>
          <p class="deps">Includes <?= implode(', ', array_map(fn($d) => '<code>' . $h($d) . '</code>', $deps)) ?></p>
<?php endif; ?>
        </div>
        <dl class="meta">
          <div><dt>Version</dt><dd><?= $h($p['version'] ?? '') ?></dd></div>
          <div><dt>Size</dt><dd><?= $h($fmtSize((int)($p['size'] ?? 0))) ?></dd></div>
          <div><dt>License</dt><dd><?= $h($p['license'] ?? '?') ?></dd></div>
          <div><dt>Download</dt><dd><a href="<?= $h($rel) ?>">zip</a></dd></div>
        </dl>
      </li>
<?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>

  <section id="use" class="group use">
    <h2>Use this registry</h2>
    <p>Point a forum at this registry with <code>--registry</code> and <code>--registry-key</code>, or verify it by
      hand:</p>
<pre><code># install a flavor with its extensions
php bin/moothold install --flavor community --registry <?= $h($base) ?>/index.json --registry-key registry.pub ...

# install a single extension
php bin/moothold ext install moothold/auth-oidc --registry <?= $h($base) ?>/index.json --registry-key registry.pub

# check the signature yourself
curl -sO <?= $h($base) ?>/index.json -sO <?= $h($base) ?>/index.json.sig -sO <?= $h($base) ?>/registry.pub
openssl dgst -sha256 -verify registry.pub -signature index.json.sig index.json</code></pre>
    <dl class="facts">
      <div><dt>Index</dt><dd><a href="index.json">index.json</a> · <a href="index.json.sig">index.json.sig</a></dd></div>
      <div><dt>Public key</dt><dd><a href="registry.pub">registry.pub</a> (RSA 2048; index.json.sig is a raw RSA-SHA256 signature)</dd></div>
<?php if ($fingerprint): ?>
      <div><dt>Key fingerprint</dt><dd><code><?= $h($fingerprint) ?></code></dd></div>
<?php endif; ?>
      <div><dt>Built</dt><dd><time datetime="<?= $h($generated) ?>"><?= $h(substr($generated, 0, 16)) ?> UTC</time></dd></div>
    </dl>
  </section>
</main>
<footer class="foot">
  <div class="wrap">Moothold is free software. Fonts: IBM Plex Sans and Fraunces, SIL Open Font License 1.1
    (<a href="assets/fonts/OFL-IBM-Plex.txt">Plex</a>, <a href="assets/fonts/OFL-Fraunces.txt">Fraunces</a>).
    This page loads nothing from other servers.</div>
</footer>
</body>
</html>
<?php
$html = (string)ob_get_clean();
$outDir = dirname($opt['output']);
if (!is_dir("$outDir/assets/fonts")) {
    mkdir("$outDir/assets/fonts", 0755, true);
}
file_put_contents($opt['output'], $html);
$assets = __DIR__ . '/catalog-assets';
copy("$assets/catalog.css", "$outDir/assets/catalog.css");
foreach (glob("$assets/fonts/*") as $f) {
    copy($f, "$outDir/assets/fonts/" . basename($f));
}
echo "Catalog written: {$opt['output']} ($total packages, $ready usable)\n";
