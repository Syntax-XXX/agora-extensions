<?php

namespace Moothold\mentions\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Moothold Mentions Extension
 * @Mention support in posts with autocomplete and notification system.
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
        // Register routes
        $api->addRoute('GET', '/mentions/autocomplete', function ($matches) {
            return $this->handleAutocomplete();
        });

        $api->addRoute('POST', '/mentions/notify', function ($matches) {
            return $this->handleNotify();
        });

        $api->addRoute('GET', '/mentions/unread', function ($matches) {
            return $this->handleUnread();
        });

        // Register event listeners
        $api->addEvent('post.created', function ($post) {
            return $this->onPostCreated($post);
        });

        // Register permissions
        $api->addPermission('view_mentions', 'View mention notifications');

        // Register assets
        $api->addAssets('css', '/assets/css/mentions.css');
        $api->addAssets('js', '/assets/js/mentions.js');
    }

    private function handleAutocomplete(): array
    {
        return ['users' => []];
    }

    private function handleNotify(): array
    {
        return ['success' => true];
    }

    private function handleUnread(): array
    {
        return ['unread' => [], 'count' => 0];
    }

    private function onPostCreated(array $post): array
    {
        $content = $post['content'] ?? '';
        $mentions = [];
        if (preg_match_all('/@(\w+)/', $content, $match)) {
            $mentions = $match[1];
        }
        $post['mentions'] = $mentions;
        return $post;
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/mentions', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
