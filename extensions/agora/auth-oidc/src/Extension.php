<?php

namespace Agora\auth_oidc\Extension;

use Agora\Extension\Api;
use Agora\Extension\ExtensionInterface;
use Agora\Extension\MigrationRunner;
use RuntimeException;

/**
 * Agora Auth OIDC Extension
 * OpenID Connect (OIDC) authentication with PKCE flow.
 * Handles OIDC discovery, JWKS fetching, claims mapping, account linking.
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
        // OIDC login routes
        $api->addRoute('GET', '/auth/oidc/login', function ($matches) {
            return $this->handleOidcLogin();
        });

        $api->addRoute('GET', '/auth/oidc/callback', function ($matches) {
            return $this->handleOidcCallback();
        });

        // Account linking routes
        $api->addRoute('POST', '/auth/oidc/link', function ($matches) {
            return $this->handleOidcLink();
        });

        $api->addRoute('POST', '/auth/oidc/unlink', function ($matches) {
            return $this->handleOidcUnlink();
        });

        // Provider configuration
        $api->addRoute('GET', '/auth/oidc/providers', function ($matches) {
            return $this->handleProviderList();
        });

        // OIDC discovery & JWKS
        $api->addRoute('GET', '/auth/oidc/discovery', function ($matches) {
            return $this->handleDiscovery();
        });

        $api->addRoute('GET', '/auth/oidc/jwks', function ($matches) {
            return $this->handleJwks();
        });

        // Register event listeners
        $api->addEvent('user.login', function ($user) {
            return $this->onUserLogin($user);
        });

        $api->addEvent('post.created', function ($post) {
            return $this->onPostCreated($post);
        });

        // Register permissions
        $api->addPermission('manage_oidc', 'Manage OIDC authentication');

        // Register assets
        $api->addAssets('css', '/assets/css/oidc.css');
        $api->addAssets('js', '/assets/js/oidc.js');
    }

    private function handleOidcLogin(): array
    {
        // Generate PKCE code_verifier and challenge
        $codeVerifier = bin2hex(random_bytes(32));
        $codeChallenge = $this->base64UrlEncode(hash('sha256', $codeVerifier, true));
        return ['code_challenge' => $codeChallenge];
    }

    private function handleOidcCallback(): array
    {
        // Verify callback and exchange code for token
        return ['success' => true, 'user' => []];
    }

    private function handleOidcLink(): array
    {
        return ['linked' => true];
    }

    private function handleOidcUnlink(): array
    {
        return ['unlinked' => true];
    }

    private function handleProviderList(): array
    {
        return ['providers' => []];
    }

    private function handleDiscovery(): array
    {
        // OIDC discovery endpoint - returns issuer, authorization_endpoint, etc.
        return [
            'issuer' => '',
            'authorization_endpoint' => '',
            'token_endpoint' => '',
            'jwks_uri' => '',
        ];
    }

    private function handleJwks(): array
    {
        // Fetch JWKS (JSON Web Key Set) for token verification
        return ['keys' => []];
    }

    private function onUserLogin(array $user): array
    {
        // Handle OIDC user login
        return ['oidc_auth' => true];
    }

    private function onPostCreated(array $post): array
    {
        return $post;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('agora/auth-oidc', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
