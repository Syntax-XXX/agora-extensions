<?php

namespace Moothold\auth_2fa\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;

class Extension implements ExtensionInterface
{
    public function register(Api $api): void
    {
        // Redirect to 2FA verification on login
        $api->addEvent('login.second_factor', function ($u = []) { 
            return TwoFactorStore::isEnabled((int)($u['id'] ?? 0)) ? ['redirect' => '/2fa/verify'] : null;
        });

        // Routes
        $root = dirname(__DIR__, 4);
        
        // GET /2fa/verify
        $api->addRoute('GET', '/2fa/verify', function () use ($root) {
            session_start();
            $p = $_SESSION['pending_2fa'] ?? null;
            if (!$p || time() - $p['ts'] > 600) {
                unset($_SESSION['pending_2fa']);
                header('Location: /login');
                exit;
            }
            
            $pageTitle = 'Enter 2FA Code';
            $lang = moothold_lang();
            $viewSlots = [];
            require $root . '/app/Views/_chrome_top.php';
            
            echo "<div class="forum-layout">
                <main class="forum-main page-narrow" id="main">
                    <h1>Authentication code or backup code</h1>
                    <form method="post" action="/2fa/verify">
                        <div class="form-group">
                            <label for="code">Authentication code or backup code</label>
                            <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Verify</button>
                        </div>
                    </form>
                </main>
            </div>";
            require $root . '/app/Views/_chrome_bottom.php';
        });

        // POST /2fa/verify
        $api->addRoute('POST', '/2fa/verify', function () use ($root) {
            session_start();
            $p = $_SESSION['pending_2fa'] ?? null;
            if (!$p || time() - $p['ts'] > 600) {
                unset($_SESSION['pending_2fa']);
                header('Location: /login');
                exit;
            }
            
            if (!validate_csrf($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                echo 'Invalid CSRF token.';
                exit;
            }
            
            if (TwoFactorStore::verifyLogin($p['user_id'], (string)($_POST['code'] ?? ''))) {
                $u = \Moothold\Core\Auth\User::find($p['user_id']);
                unset($_SESSION['pending_2fa']);
                \Moothold\Core\Auth\AuthManager::login($u);
                header('Location: ' . $p['next']);
                exit;
            }
            
            $_SESSION['pending_2fa']['tries'] = (int)($_SESSION['pending_2fa']['tries'] ?? 0) + 1;
            if ((int)($_SESSION['pending_2fa']['tries']) >= 5) {
                unset($_SESSION['pending_2fa']);
                header('Location: /login');
                exit;
            }
            
            http_response_code(422);
            echo 'That code is not valid.';
            require $root . '/app/Views/_chrome_top.php';
            echo "<div class="forum-layout">
                <main class="forum-main page-narrow" id="main">
                    <h1>Authentication code or backup code</h1>
                    <form method="post" action="/2fa/verify">
                        <div class="form-group">
                            <label for="code">Authentication code or backup code</label>
                            <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Verify</button>
                        </div>
                    </form>
                </main>
            </div>";
            require $root . '/app/Views/_chrome_bottom.php';
        });

        // GET /settings/2fa
        $api->addRoute('GET', '/settings/2fa', function () use ($root) {
            $u = \Moothold\Core\Auth\AuthManager::get_current_user();
            if (!$u) {
                header('Location: /login');
                exit;
            }
            
            $pageTitle = 'Two-factor Authentication';
            $lang = moothold_lang();
            $viewSlots = [];
            require $root . '/app/Views/_chrome_top.php';
            
            if (TwoFactorStore::isEnabled($u->id)) {
                echo "<div class="forum-layout">
                    <main class="forum-main page-narrow" id="main">
                        <h1>Two-factor authentication is ON</h1>
                        <p>You have two-factor authentication enabled.</p>
                        <form method="post" action="/settings/2fa/disable">
                            <div class="form-group">
                                <label for="password">Current password</label>
                                <input type="password" id="password" name="password" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <label for="code">Verification code</label>
                                <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Disable</button>
                            </div>
                        </form>
                    </main>
                </div>";
            } else {
                echo "<div class="forum-layout">
                    <main class="forum-main page-narrow" id="main">
                        <h1>Two-factor authentication</h1>
                        <p>Enable two-factor authentication for an extra layer of security.</p>
                        <form method="post" action="/settings/2fa/begin">
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Begin setup</button>
                            </div>
                        </form>
                    </main>
                </div>";
            }
            require $root . '/app/Views/_chrome_bottom.php';
        });

        // POST /settings/2fa/begin
        $api->addRoute('POST', '/settings/2fa/begin', function () use ($root) {
            // Login and CSRF check
            $u = \Moothold\Core\Auth\AuthManager::get_current_user();
            if (!$u) {
                header('Location: /login');
                exit;
            }
            
            if (!validate_csrf($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                echo 'Invalid CSRF token.';
                exit;
            }
            
            try {
                $secret = TwoFactorStore::begin($u->id);
            } catch (\RuntimeException $e) {
                header('Location: /settings/2fa');
                exit;
            }
            
            $pageTitle = '2FA Setup';
            $lang = moothold_lang();
            $viewSlots = [];
            require $root . '/app/Views/_chrome_top.php';
            
            echo "<div class="forum-layout">
                <main class="forum-main page-narrow" id="main">
                    <h1>Setup 2FA</h1>
                    <p>Copy the following secret key and add it to your authenticator app.</p>
                    <div class="form-group">
                        <code>{$secret}</code>
                    </div>
                    <div class="form-group">
                        <code>otpauth://totp/Moothold:{$u->username}?secret={$secret}&issuer=Moothold</code>
                    </div>
                    <p>Enter the 6-digit code from your authenticator app to confirm.</p>
                    <form method="post" action="/settings/2fa/enable">
                        <div class="form-group">
                            <label for="code">Verification code</label>
                            <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Confirm</button>
                        </div>
                    </form>
                </main>
            </div>";
            require $root . '/app/Views/_chrome_bottom.php';
        });

        // POST /settings/2fa/enable
        $api->addRoute('POST', '/settings/2fa/enable', function () use ($root) {
            $u = \Moothold\Core\Auth\AuthManager::get_current_user();
            if (!$u) {
                header('Location: /login');
                exit;
            }
            
            if (!validate_csrf($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                echo 'Invalid CSRF token.';
                exit;
            }
            
            $codes = TwoFactorStore::enable($u->id, (string)($_POST['code'] ?? ''));
            if (!$codes) {
                http_response_code(422);
                echo 'That code is not valid.';
                require $root . '/app/Views/_chrome_top.php';
                echo "<div class="forum-layout">
                    <main class="forum-main page-narrow" id="main">
                        <h1>Setup 2FA</h1>
                        <p>Enter the 6-digit code from your authenticator app to confirm.</p>
                        <form method="post" action="/settings/2fa/enable">
                            <div class="form-group">
                                <label for="code">Verification code</label>
                                <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Confirm</button>
                            </div>
                        </form>
                    </main>
                </div>";
                require $root . '/app/Views/_chrome_bottom.php';
                exit;
            }
            
            $pageTitle = '2FA Setup Complete';
            $lang = moothold_lang();
            $viewSlots = [];
            require $root . '/app/Views/_chrome_top.php';
            
            echo "<div class="forum-layout">
                <main class="forum-main page-narrow" id="main">
                    <h1>2FA Setup Complete</h1>
                    <p>Your two-factor authentication has been successfully enabled.</p>
                    <pre>" . implode("\n", $codes) . "</pre>
                    <p class="warning">Store these codes safely. They are shown only once.</p>
                </main>
            </div>";
            require $root . '/app/Views/_chrome_bottom.php';
        });

        // POST /settings/2fa/disable
        $api->addRoute('POST', '/settings/2fa/disable', function () use ($root) {
            $u = \Moothold\Core\Auth\AuthManager::get_current_user();
            if (!$u) {
                header('Location: /login');
                exit;
            }
            
            if (!validate_csrf($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                echo 'Invalid CSRF token.';
                exit;
            }
            
            if (!$u->verifyPassword((string)$_POST['password'])) {
                http_response_code(422);
                echo 'Password or code is wrong.';
                require $root . '/app/Views/_chrome_top.php';
                echo "<div class="forum-layout">
                    <main class="forum-main page-narrow" id="main">
                        <h1>Two-factor authentication</h1>
                        <p>Enter your password and verification code to disable 2FA.</p>
                        <form method="post" action="/settings/2fa/disable">
                            <div class="form-group">
                                <label for="password">Current password</label>
                                <input type="password" id="password" name="password" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <label for="code">Verification code</label>
                                <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Disable</button>
                            </div>
                        </form>
                    </main>
                </div>";
                require $root . '/app/Views/_chrome_bottom.php';
                exit;
            }
            
            if (!TwoFactorStore::verifyLogin($u->id, (string)($_POST['code'] ?? ''))) {
                http_response_code(422);
                echo 'Password or code is wrong.';
                require $root . '/app/Views/_chrome_top.php';
                echo "<div class="forum-layout">
                    <main class="forum-main page-narrow" id="main">
                        <h1>Two-factor authentication</h1>
                        <p>Enter your password and verification code to disable 2FA.</p>
                        <form method="post" action="/settings/2fa/disable">
                            <div class="form-group">
                                <label for="password">Current password</label>
                                <input type="password" id="password" name="password" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <label for="code">Verification code</label>
                                <input type="text" id="code" name="code" autocomplete="one-time-code" inputmode="numeric" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Disable</button>
                            </div>
                        </form>
                    </main>
                </div>";
                require $root . '/app/Views/_chrome_bottom.php';
                exit;
            }
            
            TwoFactorStore::disable($u->id);
            header('Location: /settings/2fa');
            exit;
        });
    }

    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}

require_once __DIR__.'/Totp.php';
require_once __DIR__.'/TwoFactorStore.php';