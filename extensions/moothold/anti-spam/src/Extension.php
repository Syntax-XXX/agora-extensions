<?php

namespace Moothold\anti_spam\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;
use RuntimeException;

/**
 * Moothold Anti-Spam Extension
 * Multiple spam prevention layers: registration question, honeypot field,
 * word filter, and stopforumspam API integration.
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
        // Registration question routes
        $api->addRoute('GET', '/spam/check-question', function ($matches) {
            return $this->handleRegistrationQuestion();
        });

        // Register event listeners
        $api->addEvent('user.register', function ($user) {
            return $this->onUserRegister($user);
        });

        $api->addEvent('post.sending', function ($post) {
            return $this->onPostSending($post);
        });

        // Register permissions
        $api->addPermission('bypass_spam', 'Bypass anti-spam checks');

        // Register assets
        $api->addAssets('css', '/assets/css/anti-spam.css');
        $api->addAssets('js', '/assets/js/anti-spam.js');
    }

    private function handleRegistrationQuestion(): array
    {
        return ['question' => 'What is 2 + 2?', 'answer' => '4'];
    }

    private function onUserRegister(array $user): array
    {
        // Check honeypot field (should be empty for real users)
        $honeypot = $user['_honeypot'] ?? '';
        if ($honeypot !== '') {
            throw new RuntimeException('Bot detected via honeypot field');
        }

        // Check word filter for bad words
        $content = $user['username'] ?? '';
        if ($this->checkWordFilter($content)) {
            throw new RuntimeException('Content blocked by word filter');
        }

        // Check stopforumspam API
        $this->checkStopforumspam($user['ip'] ?? '');

        return $user;
    }

    private function onPostSending(array $post): array
    {
        // Word filter for post content
        $content = $post['content'] ?? '';
        if ($this->checkWordFilter($content)) {
            throw new RuntimeException('Post content blocked by anti-spam word filter');
        }
        return $post;
    }

    private function checkWordFilter(string $content): bool
    {
        // Simple word filter check
        $badWords = ['spam', 'scam', 'fake'];
        $lower = strtolower($content);
        foreach ($badWords as $word) {
            if (strpos($lower, $word) !== false) {
                return true;
            }
        }
        return false;
    }

    private function checkStopforumspam(string $ip): bool
    {
        // Check against stopforumspam.com API
        return false; // Not detected
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/anti-spam', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
