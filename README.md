# Agora extensions

> ⚠️ **Early beta.** Only `agora/auth-oidc` (OpenID Connect login) works today, and it has a known account-linking
> issue (do not use `--auto-create` with an IdP where users choose their own email; see the docs). The flavors install their extension
> sets, and everything else is a placeholder that installs but does nothing yet. The
> [catalog](https://syntax-xxx.github.io/agora-extensions/) shows the status of every package.

Official extensions, themes, language packs and flavors for [Agora](https://github.com/Syntax-XXX/agora), the
modular PHP forum. This repository is also the **official registry**: its build is published on GitHub Pages, and
Agora installs and updates packages from there.

| | |
|---|---|
| Catalog | https://syntax-xxx.github.io/agora-extensions/ |
| Index | https://syntax-xxx.github.io/agora-extensions/index.json (+ `index.json.sig`) |
| Public key | [`keys/registry.pub`](keys/registry.pub), also served as `registry.pub` |
| Docs | https://syntax-xxx.github.io/agora/developers/registry/ |

## Install a package into a forum

```bash
php bin/agora ext install agora/auth-oidc \
    --registry https://syntax-xxx.github.io/agora-extensions/index.json --registry-key registry.pub
```

Agora downloads the signed index, checks the signature with the public key, downloads the zip and checks its
SHA-256 against the index. If anything does not match, nothing is installed.

## Layout

```
extensions/<vendor>/<name>/     one folder per package (extension.json, src/, migrations/, assets/)
tools/build.php                 packs every package into a zip and writes index.json
tools/sign.php                  signs index.json (RSA-SHA256, raw signature in index.json.sig)
tools/keygen.php                creates a new key pair (only for a new registry)
tools/catalog.php               renders index.json as the HTML catalog
tools/stability.json            status per package shown in the catalog (stable/beta/preview/placeholder)
tools/publish.sh                build + sign + catalog + self-check, then push to the gh-pages branch
keys/registry.pub               public key that forums use to verify the index (the private key is never committed)
```

## Publish a new registry version (maintainers)

1. Commit your changes. `publish.sh` only publishes what is committed (`git archive HEAD`).
2. Raise a package's `version` in its `extension.json` when it changed, otherwise forums will not update it.
3. Run `tools/publish.sh --dry-run`, look at `dist/index.html`, then run `tools/publish.sh`.

The script refuses to publish if the private key does not match `keys/registry.pub`, if a zip does not match its
hash, or if the signature does not verify. It looks for the private key in `~/.config/agora/registry.key`
(override with `AGORA_REGISTRY_KEY`). Keep a backup of that key somewhere safe: without it no update can be signed.

GitHub Pages serves the `gh-pages` branch. Each publish replaces that branch with a single commit.

## Write your own extension

See the [extension SDK guide](https://syntax-xxx.github.io/agora/developers/extensions/). Third-party
extensions do not have to live here: any static web host can serve a registry built with these tools and signed
with your own key.

## License

The manifests declare MIT for each package; a license for the repository as a whole has not been chosen yet. The
catalog's fonts are IBM Plex Sans and Fraunces under the SIL Open Font License 1.1
(`tools/catalog-assets/fonts/OFL-*.txt`).
