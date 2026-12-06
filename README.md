# Agora extensions

> ⚠️ **Early beta / test version. Placeholders only - do not install these extensions on a real forum.**
> Most extensions here are skeletons with hard-coded return values. In particular `agora/auth-oidc` does **not**
> verify anything yet and would allow logins without authentication.

Official extensions, themes, language packs and flavors for [Agora](https://github.com/Syntax-XXX/agora), the
modular PHP forum.

When finished, `tools/build.php` packs every folder under `extensions/` into a zip, writes a registry index and
signs it with Ed25519 (`tools/sign.php`). The result is published on GitHub Pages, and Agora installs and updates
extensions from there via its setup wizard and admin area.

## Planned extensions

OpenID Connect SSO, TOTP two-factor login, anti-spam, reactions, mentions, private messages, polls, solved answers,
post voting, tags, bookmarks/watching, trust levels, badges, advanced search, link previews, drafts, wiki posts,
email notifications/digests, RSS/SEO, API + webhooks, privacy-friendly statistics, announcements, PWA/push, LDAP,
extra themes and flavors (Community, Support/Q&A, Intranet). See the core repository's
[FORUM_SPEC.md](https://github.com/Syntax-XXX/agora/blob/master/FORUM_SPEC.md), section 4.

## Status

| Extension | State |
|---|---|
| all | ❌ placeholder / stub, not functional |
| registry tooling (`tools/`) | 🟡 first version, untested |

## License

Not chosen yet. Until then, all rights reserved.
