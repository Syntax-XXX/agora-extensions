<?php

namespace Moothold\auth_oidc\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;
use RuntimeException;

/**
 * Moothold Auth OIDC Extension
 * OpenID Connect (OIDC) authentication with PKCE flow.
 * Handles OIDC discovery, JWKS fetching, claims mapping, account linking.
 */
class Extension implements ExtensionInterface
{
    private string $basePath;
    private array $providers = [];

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    public function setBasePath(string $basePath): void
    {
        $this->basePath = $basePath;
    }

    /**
     * Register routes, events, assets, permissions.
     */
    public function register(Api $api): void
    {
        // OIDC login routes (dynamic per provider slug)
        $api->addRoute('GET', '/auth/oidc/{slug}', function ($matches) {
            return $this->handleOidcLogin($matches['slug'] ?? '');
        });

        $api->addRoute('GET', '/auth/oidc/{slug}/callback', function ($matches) {
            return $this->handleOidcCallback($matches['slug'] ?? '');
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

        // OIDC discovery & JWKS (per provider)
        $api->addRoute('GET', '/auth/oidc/{slug}/discovery', function ($matches) {
            return $this->handleDiscovery($matches['slug'] ?? '');
        });

        $api->addRoute('GET', '/auth/oidc/{slug}/jwks', function ($matches) {
            return $this->handleJwks($matches['slug'] ?? '');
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

    /**
     * Load OIDC providers from config file.
     */
    private function loadProviders(): array
    {
        if (empty($this->providers)) {
            $configFile = $this->basePath . '/storage/config/oidc_providers.json';
            if (file_exists($configFile)) {
                $this->providers = json_decode(file_get_contents($configFile), true) ?: [];
            }
        }
        return $this->providers;
    }

    /**
     * Get provider by slug.
     */
    private function getProvider(string $slug): ?array
    {
        $providers = $this->loadProviders();
        $p = $providers[$slug] ?? null;
        if (!is_array($p)) { return null; }
        $p['slug'] = $slug;
        $p['auto_create'] = $p['auto_create'] ?? true;
        return $p;
    }

    /**
     * Handle OIDC login - redirect to provider with PKCE.
     */
    private function handleOidcLogin(string $slug): array
    {
        $provider = $this->getProvider($slug);
        if (!$provider) {
            http_response_code(404);
            return ['error' => 'OIDC provider not found'];
        }

        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Generate PKCE code_verifier and challenge (S256)
        $codeVerifier = bin2hex(random_bytes(32));
        $codeChallenge = $this->base64UrlEncode(hash('sha256', $codeVerifier, true));

        // Generate state and nonce
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));

        // Store in session
        $_SESSION['oidc_flow'][$slug] = [
            'code_verifier' => $codeVerifier,
            'state' => $state,
            'nonce' => $nonce,
            'provider' => $slug,
            'started_at' => time(),
        ];

        // Build authorization URL
        $issuer = rtrim($provider['issuer'], '/');
        // Ensure we have discovery info
        $discovery = $this->fetchDiscovery($issuer);
        $authEndpoint = $discovery['authorization_endpoint'] ?? $issuer . '/authorize';

        $params = [
            'response_type' => 'code',
            'client_id' => $provider['client_id'],
            'redirect_uri' => $this->getCallbackUrl($slug),
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];

        $authUrl = $authEndpoint . '?' . http_build_query($params);

        // Redirect to provider
        header('Location: ' . $authUrl);
        exit;
    }

    /**
     * Handle OIDC callback - exchange code for tokens and create/login user.
     */
    private function handleOidcCallback(string $slug): array
    {
        $provider = $this->getProvider($slug);
        if (!$provider) {
            http_response_code(404);
            return ['error' => 'OIDC provider not found'];
        }

        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Validate state
        $state = $_GET['state'] ?? '';
        $code = $_GET['code'] ?? '';
        $error = $_GET['error'] ?? '';

        if ($error) {
            http_response_code(400);
            return ['error' => 'OIDC error: ' . $error . ' - ' . ($_GET['error_description'] ?? '')];
        }

        if (empty($code)) {
            http_response_code(400);
            return ['error' => 'No authorization code received'];
        }

        // Retrieve flow from session
        $flow = $_SESSION['oidc_flow'][$slug] ?? null;
        if (!$flow) {
            http_response_code(400);
            return ['error' => 'No OIDC flow in session'];
        }

        // Verify state
        if (!hash_equals($flow['state'], $state)) {
            http_response_code(400);
            return ['error' => 'Invalid state parameter'];
        }

        // Fetch tokens
        $issuer = rtrim($provider['issuer'], '/');
        $discovery = $this->fetchDiscovery($issuer);
        $tokenEndpoint = $discovery['token_endpoint'] ?? $issuer . '/token';

        $tokenResponse = $this->exchangeCodeForTokens($tokenEndpoint, $code, $slug, $flow['code_verifier'], $provider);
        if (!$tokenResponse || empty($tokenResponse['id_token'])) {
            http_response_code(400);
            return ['error' => 'Failed to obtain ID token'];
        }

        // Verify ID token
        $claims = $this->verifyIdToken($tokenResponse['id_token'], $provider, $flow['nonce']);
        if (!$claims) {
            http_response_code(400);
            return ['error' => 'ID token verification failed'];
        }

        // Extract user info from claims
        $sub = $claims['sub'] ?? '';
        $email = $claims['email'] ?? '';
        $preferredUsername = $claims['preferred_username'] ?? '';
        $name = $claims['name'] ?? $preferredUsername ?? $sub;

        if (empty($sub)) {
            http_response_code(400);
            return ['error' => 'Missing subject claim in ID token'];
        }

        // Find or create user
        $user = $this->findOrCreateUser($provider, $sub, $email, $name, $preferredUsername, $claims);
        if (!$user) {
            http_response_code(500);
            return ['error' => 'Failed to create or link user'];
        }

        // Refuse suspended/banned accounts (REVIEW 48)
        if (!empty($user['is_suspended']) || in_array($user['status'] ?? 'active', ['suspended', 'banned'], true)) {
            http_response_code(403);
            return ['error' => 'Account suspended'];
        }

        // Log the user in
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $__u = \Moothold\Core\Auth\User::find((int)$user['id']);
        if (!$__u) { http_response_code(500); return ['error' => 'Failed to load user']; }
        \Moothold\Core\Auth\AuthManager::login($__u);

        // Clean up flow
        unset($_SESSION['oidc_flow'][$slug]);

        // Redirect to home or admin
        header('Location: /');
        exit;
    }

    /**
     * Exchange authorization code for tokens.
     */
    private function exchangeCodeForTokens(string $tokenEndpoint, string $code, string $slug, string $codeVerifier, array $provider): ?array
    {
        $data = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->getCallbackUrl($slug),
            'client_id' => $provider['client_id'],
            'client_secret' => $provider['client_secret'],
            'code_verifier' => $codeVerifier,
        ];

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/x-www-form-urlencoded',
                'content' => http_build_query($data),
                'timeout' => 30,
            ],
        ]);

        $response = @file_get_contents($tokenEndpoint, false, $context);
        if ($response === false) {
            return null;
        }

        return json_decode($response, true);
    }

    /**
     * Verify ID token signature and claims.
     */
    private function verifyIdToken(string $idToken, array $provider, string $expectedNonce): ?array
    {
        // Split JWT
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return null;
        }

        list($headerB64, $payloadB64, $signatureB64) = $parts;

        // Decode header
        $headerJson = $this->base64UrlDecode($headerB64);
        if ($headerJson === false) {
            return null;
        }
        $header = json_decode($headerJson, true);
        if ($header === null) {
            return null;
        }

        // Reject alg=none
        if (($header['alg'] ?? '') === 'none') {
            return null;
        }

        // Only support RS256
        if (($header['alg'] ?? '') !== 'RS256') {
            return null;
        }

        // Decode payload
        $payloadJson = $this->base64UrlDecode($payloadB64);
        if ($payloadJson === false) {
            return null;
        }
        $payload = json_decode($payloadJson, true);
        if ($payload === null) {
            return null;
        }

        // Verify nonce
        if (!hash_equals($payload['nonce'] ?? '', $expectedNonce)) {
            return null;
        }

        // Verify audience
        if (($payload['aud'] ?? '') !== $provider['client_id']) {
            return null;
        }

        // Verify expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        // Verify issuer
        $issuer = rtrim($provider['issuer'], '/');
        if (($payload['iss'] ?? '') !== $issuer) {
            return null;
        }

        // Verify signature using JWKS
        $jwks = $this->fetchJwks($issuer);
        $kid = $header['kid'] ?? '';
        $key = null;
        foreach ($jwks['keys'] ?? [] as $jwk) {
            if (($jwk['kid'] ?? '') === $kid) {
                $key = $this->jwkToPublicKey($jwk);
                break;
            }
        }

        if (!$key) {
            return null;
        }

        $signingInput = $headerB64 . '.' . $payloadB64;
        $signature = $this->base64UrlDecode($signatureB64, true);
        if ($signature === false) {
            return null;
        }

        $ok = openssl_verify($signingInput, $signature, $key, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            return null;
        }

        return $payload;
    }

    /**
     * Fetch OIDC discovery document.
     */
    private function fetchDiscovery(string $issuer): array
    {
        $cacheKey = 'oidc_discovery_' . md5($issuer);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION[$cacheKey])) {
            return $_SESSION[$cacheKey];
        }

        $url = rtrim($issuer, '/') . '/.well-known/openid-configuration';
        $context = stream_context_create(['http' => ['timeout' => 10]]);
        $response = @file_get_contents($url, false, $context);
        
        $discovery = [];
        if ($response !== false) {
            $discovery = json_decode($response, true) ?: [];
        }
        
        // Fallback defaults
        $discovery += [
            'authorization_endpoint' => $issuer . '/authorize',
            'token_endpoint' => $issuer . '/token',
            'jwks_uri' => $issuer . '/jwks',
            'issuer' => $issuer,
        ];

        $_SESSION[$cacheKey] = $discovery;
        return $discovery;
    }

    /**
     * Fetch JWKS from provider.
     */
    private function fetchJwks(string $issuer): array
    {
        $cacheKey = 'oidc_jwks_' . md5($issuer);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION[$cacheKey])) {
            return $_SESSION[$cacheKey];
        }

        $discovery = $this->fetchDiscovery($issuer);
        $url = $discovery['jwks_uri'] ?? $issuer . '/jwks';

        $context = stream_context_create(['http' => ['timeout' => 10]]);
        $response = @file_get_contents($url, false, $context);
        
        $jwks = ['keys' => []];
        if ($response !== false) {
            $jwks = json_decode($response, true) ?: ['keys' => []];
        }

        $_SESSION[$cacheKey] = $jwks;
        return $jwks;
    }

    /**
     * Convert JWK to OpenSSL public key resource.
     */
    private function jwkToPublicKey(array $jwk)
    {
        if (($jwk['kty'] ?? '') !== 'RSA') {
            return false;
        }

        $n = $this->base64UrlDecode($jwk['n'] ?? '', true);
        $e = $this->base64UrlDecode($jwk['e'] ?? '', true);
        if ($n === false || $e === false) {
            return false;
        }

        // Convert to PEM format
        $modulus = $this->bigIntToHex($n);
        $exponent = $this->bigIntToHex($e);

        // Build DER structure for RSA public key
        $der = $this->buildRsaPublicKeyDer($modulus, $exponent);
        if (!$der) {
            return false;
        }

        $pem = "-----BEGIN PUBLIC KEY-----\n" .
               chunk_split(base64_encode($der), 64, "\n") .
               "-----END PUBLIC KEY-----\n";

        return openssl_pkey_get_public($pem);
    }

    private function bigIntToHex(string $bytes): string
    {
        return bin2hex($bytes);
    }

    private function buildRsaPublicKeyDer(string $modulusHex, string $exponentHex): string
    {
        // Build RSAPublicKey SEQUENCE { modulus INTEGER, publicExponent INTEGER }
        $modulus = hex2bin($modulusHex);
        $exponent = hex2bin($exponentHex);

        // Ensure positive integers (no leading 0x00 if high bit not set)
        if (strlen($modulus) > 0 && ord($modulus[0]) >= 0x80) {
            $modulus = "\x00" . $modulus;
        }
        if (strlen($exponent) > 0 && ord($exponent[0]) >= 0x80) {
            $exponent = "\x00" . $exponent;
        }

        $modulusDer = "\x02" . $this->derLength(strlen($modulus)) . $modulus;
        $exponentDer = "\x02" . $this->derLength(strlen($exponent)) . $exponent;
        $rsaPublicKey = $modulusDer . $exponentDer;
        $rsaPublicKeyDer = "\x30" . $this->derLength(strlen($rsaPublicKey)) . $rsaPublicKey;

        // Build SubjectPublicKeyInfo SEQUENCE {
        //   algorithm SEQUENCE { OID rsaEncryption, NULL },
        //   subjectPublicKey BIT STRING { RSAPublicKey }
        // }
        // OID for rsaEncryption (1.2.840.113549.1.1.1)
        $oidDer = "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01";
        $nullDer = "\x05\x00";
        $algorithmDer = "\x30" . $this->derLength(strlen($oidDer) + strlen($nullDer)) . $oidDer . $nullDer;

        // BIT STRING with 0 unused bits
        $bitString = "\x00" . $rsaPublicKeyDer;
        $bitStringDer = "\x03" . $this->derLength(strlen($bitString)) . $bitString;

        $sequence = $algorithmDer . $bitStringDer;
        return "\x30" . $this->derLength(strlen($sequence)) . $sequence;
    }

    private function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        $bytes = '';
        while ($length > 0) {
            $bytes = chr($length & 0xFF) . $bytes;
            $length >>= 8;
        }
        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    /**
     * Find or create user from OIDC claims.
     */
    private function findOrCreateUser(array $provider, string $sub, string $email, string $name, string $preferredUsername, array $claims): ?array
    {
        $dataDir = $this->basePath . '/storage/data';
        $usersFile = $dataDir . '/users.json';
        $oidcLinksFile = $dataDir . '/oidc_links.json';

        // Load users
        $users = [];
        if (file_exists($usersFile)) {
            $users = json_decode(file_get_contents($usersFile), true) ?: [];
        }

        // Load OIDC links
        $links = [];
        if (file_exists($oidcLinksFile)) {
            $links = json_decode(file_get_contents($oidcLinksFile), true) ?: [];
        }

        $slug = $provider['slug'];

        // Check if this OIDC identity is already linked
        if (isset($links[$slug][$sub])) {
            $userId = $links[$slug][$sub];
            foreach ($users as $user) {
                if ($user['id'] == $userId) {
                    return $user;
                }
            }
        }

        // Never link an external identity to an existing local account by email (account takeover, REVIEW 34).
        // Only store the email if it is verified and not already used by a local account.
        $emailVerified = ($claims['email_verified'] ?? false) === true;
        if ($email) {
            foreach ($users as $user) {
                if (strtolower((string)($user['email'] ?? '')) === strtolower($email)) {
                    $email = '';
                    break;
                }
            }
            if (!$emailVerified) {
                $email = '';
            }
        }

        // Create new user if auto_create is enabled
        if (!$provider['auto_create']) {
            return null;
        }

        // Generate username
        $username = $preferredUsername;
        if (empty($username)) {
            $username = $name;
        }
        if (empty($username)) {
            $username = 'oidc_' . substr($sub, 0, 12);
        }
        // Sanitize username
        $username = preg_replace('/[^a-zA-Z0-9_-]/', '_', $username);
        // Ensure uniqueness
        $originalUsername = $username;
        $counter = 1;
        while (true) {
            $exists = false;
            foreach ($users as $user) {
                if (strtolower($user['username']) === strtolower($username)) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) break;
            $username = $originalUsername . '_' . $counter++;
        }

        // Create user
        $newId = 1;
        foreach ($users as $user) {
            if ($user['id'] >= $newId) {
                $newId = $user['id'] + 1;
            }
        }

        $newUser = [
            'id' => $newId,
            'username' => $username,
            'email' => $email,
            'password_hash' => '',
            'role' => 'member',
            'created_at' => date('Y-m-d H:i:s'),
            'is_suspended' => false,
            'oidc_provider' => $slug,
            'oidc_sub' => $sub,
        ];

        $users[] = $newUser;
        file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));

        // Link OIDC identity
        $links[$slug][$sub] = $newId;
        file_put_contents($oidcLinksFile, json_encode($links, JSON_PRETTY_PRINT));

        return $newUser;
    }

    /**
     * Get callback URL for a provider.
     */
    private function getCallbackUrl(string $slug): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8088';
        return $scheme . '://' . $host . '/auth/oidc/' . $slug . '/callback';
    }

    /**
     * Handle OIDC link (account linking).
     */
    private function handleOidcLink(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            return ['error' => 'Not logged in'];
        }

        // This would initiate a flow to link another OIDC identity
        // Simplified for now
        return ['linked' => true];
    }

    /**
     * Handle OIDC unlink.
     */
    private function handleOidcUnlink(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            return ['error' => 'Not logged in'];
        }

        $slug = $_POST['provider'] ?? '';
        if (empty($slug)) {
            http_response_code(400);
            return ['error' => 'Provider required'];
        }

        $dataDir = $this->basePath . '/storage/data';
        $oidcLinksFile = $dataDir . '/oidc_links.json';
        $links = [];
        if (file_exists($oidcLinksFile)) {
            $links = json_decode(file_get_contents($oidcLinksFile), true) ?: [];
        }

        if (isset($links[$slug])) {
            // Remove links for this user
            foreach ($links[$slug] as $sub => $userId) {
                if ($userId == $_SESSION['user_id']) {
                    unset($links[$slug][$sub]);
                    break;
                }
            }
            file_put_contents($oidcLinksFile, json_encode($links, JSON_PRETTY_PRINT));
        }

        return ['unlinked' => true];
    }

    /**
     * Handle provider list.
     */
    private function handleProviderList(): array
    {
        $providers = $this->loadProviders();
        $result = [];
        foreach ($providers as $slug => $provider) {
            $result[] = [
                'slug' => $slug,
                'issuer' => $provider['issuer'],
                'client_id' => $provider['client_id'],
                'auto_create' => $provider['auto_create'] ?? false,
                'sso_only' => $provider['sso_only'] ?? false,
                'login_url' => '/auth/oidc/' . $slug,
            ];
        }
        return ['providers' => $result];
    }

    /**
     * Handle OIDC discovery.
     */
    private function handleDiscovery(string $slug): array
    {
        $provider = $this->getProvider($slug);
        if (!$provider) {
            http_response_code(404);
            return ['error' => 'Provider not found'];
        }
        return $this->fetchDiscovery($provider['issuer']);
    }

    /**
     * Handle JWKS.
     */
    private function handleJwks(string $slug): array
    {
        $provider = $this->getProvider($slug);
        if (!$provider) {
            http_response_code(404);
            return ['error' => 'Provider not found'];
        }
        return $this->fetchJwks($provider['issuer']);
    }

    private function onUserLogin(array $user): array
    {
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

    private function base64UrlDecode(string $data, bool $raw = false)
    {
        $data = strtr($data, '-_', '+/');
        $pad = strlen($data) % 4;
        if ($pad) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            return false;
        }
        return $raw ? $decoded : $decoded;
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/auth-oidc', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
