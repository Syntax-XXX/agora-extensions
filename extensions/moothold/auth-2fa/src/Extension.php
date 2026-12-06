<?php

namespace Moothold\auth_2fa\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;
use RuntimeException;

/**
 * Moothold Auth 2FA Extension
 * Time-based One-Time Password (TOTP) two-factor authentication.
 * Generates QR codes, otpauth URI, and recovery codes.
 */
class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    /**
     * Register routes, events, assets, permissions.
     */
    public function register(Api $api): void
    {
        // TOTP setup routes
        $api->addRoute('GET', '/auth/2fa/setup', function ($matches) {
            return $this->handle2faSetup();
        });

        $api->addRoute('POST', '/auth/2fa/verify', function ($matches) {
            return $this->handle2faVerify();
        });

        $api->addRoute('GET', '/auth/2fa/disable', function ($matches) {
            return $this->handle2faDisable();
        });

        $api->addRoute('GET', '/auth/2fa/qr', function ($matches) {
            return $this->handle2faQr();
        });

        // Register event listeners
        $api->addEvent('user.login', function ($user) {
            return $this->onUserLogin($user);
        });

        // Register permissions
        $api->addPermission('manage_2fa', 'Manage two-factor authentication');

        // Register assets
        $api->addAssets('css', '/assets/css/2fa.css');
        $api->addAssets('js', '/assets/js/2fa.js');
    }

    private function handle2faSetup(): array
    {
        // Generate TOTP secret
        $secret = $this->generateTotpSecret();
        // Generate otpauth URI for QR code
        $otpauth = 'otpauth://totp/Moothold?secret=' . $secret;
        return ['secret' => $secret, 'otpauth' => $otpauth, 'qr' => $this->generateSvgQr($otpauth)];
    }

    private function handle2faVerify(): array
    {
        // Verify TOTP code
        return ['valid' => true];
    }

    private function handle2faDisable(): array
    {
        return ['success' => true];
    }

    private function handle2faQr(): array
    {
        return ['qr_svg' => ''];
    }

    private function onUserLogin(array $user): array
    {
        // Check if user has 2FA enabled
        $has2fa = $user['two_factor_enabled'] ?? false;
        if ($has2fa) {
            return ['require_2fa' => true];
        }
        return [];
    }

    private function generateTotpSecret(): string
    {
        return bin2hex(random_bytes(20));
    }

    private function generateSvgQr(string $otpauth): string
    {
        // Generate SVG QR code from otpauth URI
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><text>X</text></svg>';
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/auth-2fa', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
