#!/usr/bin/env bash
# Publish the official Moothold registry to GitHub Pages (branch gh-pages).
#
#   tools/publish.sh            build + sign + push
#   tools/publish.sh --dry-run  build + sign into ./dist only, push nothing
#
# What it does:
#   1. exports the committed state of this repo (HEAD) - uncommitted changes are never published
#   2. tools/build.php --all  -> dist/index.json + dist/packages/<vendor>/<name>/<name>-<version>.zip
#   3. tools/sign.php         -> dist/index.json.sig (signed with the registry private key)
#   4. tools/catalog.php      -> dist/index.html (human-readable catalog)
#   5. copies keys/registry.pub, adds .nojekyll, and force-pushes dist/ as the only commit of branch gh-pages
#
# The private key never enters git or CI. Default location: ~/.config/moothold/registry.key
# (override with MOOTHOLD_REGISTRY_KEY=/path/to/key). Keep a backup of it: without it no update can be signed,
# and every installed forum would have to trust a new public key.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BASE_URL="${MOOTHOLD_REGISTRY_URL:-https://syntax-xxx.github.io/moothold-extensions}"
KEY="${MOOTHOLD_REGISTRY_KEY:-$HOME/.config/moothold/registry.key}"
DRY=false
[ "${1:-}" = "--dry-run" ] && DRY=true

[ -f "$KEY" ] || { echo "registry private key not found: $KEY" >&2; exit 1; }
openssl pkey -in "$KEY" -pubout 2>/dev/null | cmp -s - "$ROOT/keys/registry.pub" \
  || { echo "private key does not match keys/registry.pub - refusing to publish" >&2; exit 1; }

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT
git -C "$ROOT" archive HEAD | tar -x -C "$WORK"
DIST="$WORK/dist"

( cd "$WORK" && php tools/build.php --all --base-url "$BASE_URL" --output "$DIST" ${CORE_DIR:+--core-dir "$CORE_DIR"} )
( cd "$WORK" && php tools/sign.php "$DIST/index.json" --key-file "$KEY" )
( cd "$WORK" && php tools/catalog.php "$DIST/index.json" --stability tools/stability.json \
      --registry-url "$BASE_URL" --pubkey keys/registry.pub --output "$DIST/index.html" )

cp "$WORK/keys/registry.pub" "$DIST/registry.pub"
touch "$DIST/.nojekyll"

# self-check: every package hash matches, the signature verifies with the public key
php -r '
  $d = $argv[1]; $i = json_decode(file_get_contents("$d/index.json"), true);
  foreach (array_merge($i["packages"] ?? [], $i["flavors"] ?? []) as $p) {
    $f = $d . substr($p["download_url"], strlen($argv[2]));
    if (!is_file($f) || hash_file("sha256", $f) !== $p["sha256"]) { fwrite(STDERR, "hash mismatch: {$p["id"]}\n"); exit(1); }
  }
  echo count($i["packages"] ?? []) . " packages, " . count($i["flavors"] ?? []) . " flavors: hashes OK\n";
' "$DIST" "$BASE_URL"
openssl dgst -sha256 -verify "$DIST/registry.pub" -signature "$DIST/index.json.sig" "$DIST/index.json" >/dev/null \
  && echo "index.json.sig: signature OK" \
  || { echo "index.json.sig does not verify" >&2; exit 1; }

if $DRY; then
  rm -rf "$ROOT/dist"; cp -r "$DIST" "$ROOT/dist"
  echo "dry run: result in $ROOT/dist (not pushed)"
  exit 0
fi

REMOTE="$(git -C "$ROOT" remote get-url origin)"
SRC_REV="$(git -C "$ROOT" rev-parse --short HEAD)"
cd "$DIST"
git init -q -b gh-pages
git add -A
git -c user.name="$(git -C "$ROOT" config user.name)" -c user.email="$(git -C "$ROOT" config user.email)" \
    commit -q -m "registry build from $SRC_REV ($(date -u +%Y-%m-%dT%H:%MZ))"
git push -q -f "$REMOTE" gh-pages
echo "published $SRC_REV to $BASE_URL"
