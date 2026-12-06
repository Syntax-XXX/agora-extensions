# Agora Extension Registry — Static Host

This repository hosts the official Agora extensions as downloadable packages.

## Registry API

The registry serves these endpoints at the repository root URL:

| Endpoint | Returns |
|---|---|
| `/registry.json` | JSON manifest of all extensions |
| `/extensions/{id}/download` | Extension .zip file |
| `/extensions/{id}/sha256` | SHA-256 hash of the .zip |

## Structure

```
extensions/
  agora/
    auth-2fa/
      extension.json
      src/Extension.php
      migrations/
      ...
    anti-spam/
      ...
    auth-oidc/
      ...
    reactions/
      ...
    mentions/
      ...
```

## Building

1. Create a signing key pair:
   ```
   php tools/keygen.php
   ```

2. Build an extension:
   ```
   php tools/build.php extensions/agora/reactions
   ```

3. Sign the extension:
   ```
   php tools/sign.php agora/reactions.zip
   ```

4. Move the .zip and .sig files to `public/extensions/agora/reactions/`

## Deploying

Push to `main`/`master` — the GitHub Pages workflow deploys to the `public/` directory.
