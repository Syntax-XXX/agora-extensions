<?php

namespace Moothold\auth_2fa\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;

require_once __DIR__ . '/Totp.php';
require_once __DIR__ . '/TwoFactorStore.php';

class Extension implements ExtensionInterface
{
    private const MAX_TRIES = 5;

    private static function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

    /** Render $inner inside the forum chrome. */
    private static function page(string $root, string $title, string $inner, int $status = 200): void
    {
        http_response_code($status);
        $pageTitle = $title;
        $lang = moothold_lang();
        $viewSlots = [];
        require $root . '/app/Views/_chrome_top.php';
        echo '<div class="forum-layout"><main class="forum-main page-narrow" id="main"><h1>' . self::h($title) . '</h1>' . $inner . '</main></div>';
        require $root . '/app/Views/_chrome_bottom.php';
    }

    private static function field(string $id, string $label, string $type = 'text', string $extra = ''): string
    {
        return '<div class="form-group"><label for="' . $id . '">' . $label . '</label><input type="' . $type . '" id="' . $id . '" name="' . $id . '" class="form-input" required ' . $extra . '></div>';
    }

    private static function codeForm(string $action, string $button, bool $withPassword = false): string
    {
        return '<form method="post" action="' . $action . '">' . csrf_field()
            . ($withPassword ? self::field('password', 'Current password', 'password', 'autocomplete="current-password"') : '')
            . self::field('code', 'Authentication code or backup code', 'text', 'autocomplete="one-time-code" inputmode="numeric"')
            . '<div class="form-group"><button type="submit" class="btn btn-primary">' . $button . '</button></div></form>';
    }

    private static function pending(): ?array
    {
        $p = $_SESSION['pending_2fa'] ?? null;
        if (!is_array($p) || time() - (int)($p['ts'] ?? 0) > 600) { unset($_SESSION['pending_2fa']); return null; }
        return $p;
    }

    private static function user()
    {
        return \Moothold\Core\Auth\AuthManager::get_current_user();
    }

    private static function csrfOrDie(): void
    {
        if (!validate_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo 'Invalid CSRF token.'; exit; }
    }

    public function register(Api $api): void
    {
        $root = dirname(__DIR__, 4);

        $api->addEvent('login.second_factor', function ($u = []) {
            return TwoFactorStore::isEnabled((int)($u['id'] ?? 0)) ? ['redirect' => '/2fa/verify'] : null;
        });

        $api->addRoute('GET', '/2fa/verify', function () use ($root) {
            if (self::pending() === null) { header('Location: /login'); exit; }
            self::page($root, 'Enter your authentication code', self::codeForm('/2fa/verify', 'Verify'));
        });

        $api->addRoute('POST', '/2fa/verify', function () use ($root) {
            $p = self::pending();
            if ($p === null) { header('Location: /login'); exit; }
            self::csrfOrDie();
            if (TwoFactorStore::verifyLogin((int)$p['user_id'], (string)($_POST['code'] ?? ''))) {
                $u = \Moothold\Core\Auth\User::find((int)$p['user_id']);
                unset($_SESSION['pending_2fa']);
                if ($u) {
                    \Moothold\Core\Auth\AuthManager::login($u);
                    header('Location: ' . ($p['next'] ?? '/'));
                    exit;
                }
                header('Location: /login'); exit;
            }
            $_SESSION['pending_2fa']['tries'] = (int)($p['tries'] ?? 0) + 1;
            if ($_SESSION['pending_2fa']['tries'] >= self::MAX_TRIES) {
                unset($_SESSION['pending_2fa']);
                header('Location: /login'); exit;
            }
            self::page($root, 'Enter your authentication code', '<p class="alert alert-danger" role="alert">That code is not valid.</p>' . self::codeForm('/2fa/verify', 'Verify'), 422);
        });

        $api->addRoute('GET', '/settings/2fa', function () use ($root) {
            $u = self::user();
            if (!$u) { header('Location: /login'); exit; }
            if (TwoFactorStore::isEnabled((int)$u->id)) {
                self::page($root, 'Two-factor authentication is on',
                    '<p>To turn it off, confirm with your password and a current code.</p>' . self::codeForm('/settings/2fa/disable', 'Disable two-factor', true));
            } else {
                self::page($root, 'Two-factor authentication',
                    '<p>Protect your account with a one-time code from an authenticator app.</p><form method="post" action="/settings/2fa/begin">' . csrf_field()
                    . '<button type="submit" class="btn btn-primary">Begin setup</button></form>');
            }
        });

        $api->addRoute('POST', '/settings/2fa/begin', function () use ($root) {
            $u = self::user();
            if (!$u) { header('Location: /login'); exit; }
            self::csrfOrDie();
            try { $secret = TwoFactorStore::begin((int)$u->id); } catch (\RuntimeException $e) { header('Location: /settings/2fa'); exit; }
            $uri = Totp::uri($secret, (string)$u->username, 'Moothold');
            self::page($root, 'Set up two-factor authentication',
                '<p>Add this key to your authenticator app (or open <a href="' . self::h($uri) . '">the setup link</a>):</p><p><code>' . self::h($secret) . '</code></p>'
                . '<form method="post" action="/settings/2fa/enable">' . csrf_field()
                . self::field('code', 'Code from the app', 'text', 'autocomplete="one-time-code" inputmode="numeric"')
                . '<div class="form-group"><button type="submit" class="btn btn-primary">Turn on</button></div></form>');
        });

        $api->addRoute('POST', '/settings/2fa/enable', function () use ($root) {
            $u = self::user();
            if (!$u) { header('Location: /login'); exit; }
            self::csrfOrDie();
            $codes = TwoFactorStore::enable((int)$u->id, (string)($_POST['code'] ?? ''));
            if ($codes === null) {
                $secret = (string)TwoFactorStore::secret((int)$u->id);
                self::page($root, 'Set up two-factor authentication',
                    '<p class="alert alert-danger" role="alert">That code is not valid. Try the next code.</p><p><code>' . self::h($secret) . '</code></p>'
                    . '<form method="post" action="/settings/2fa/enable">' . csrf_field()
                    . self::field('code', 'Code from the app', 'text', 'autocomplete="one-time-code" inputmode="numeric"')
                    . '<div class="form-group"><button type="submit" class="btn btn-primary">Turn on</button></div></form>', 422);
                return;
            }
            $list = '';
            foreach ($codes as $c) { $list .= '<li><code>' . self::h($c) . '</code></li>'; }
            self::page($root, 'Two-factor authentication is on',
                '<p>Save these backup codes now. Each works once and they are not shown again.</p><ul>' . $list . '</ul>');
        });

        $api->addRoute('POST', '/settings/2fa/disable', function () use ($root) {
            $u = self::user();
            if (!$u) { header('Location: /login'); exit; }
            self::csrfOrDie();
            if (!$u->verifyPassword((string)($_POST['password'] ?? '')) || !TwoFactorStore::verifyLogin((int)$u->id, (string)($_POST['code'] ?? ''))) {
                self::page($root, 'Two-factor authentication is on',
                    '<p class="alert alert-danger" role="alert">Password or code is wrong.</p>' . self::codeForm('/settings/2fa/disable', 'Disable two-factor', true), 422);
                return;
            }
            TwoFactorStore::disable((int)$u->id);
            header('Location: /settings/2fa');
            exit;
        });
    }

    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}
