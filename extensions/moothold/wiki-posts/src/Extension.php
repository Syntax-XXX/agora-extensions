<?php

namespace Moothold\wiki_posts\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Moothold Wiki Posts Extension
 * Allows collaborative wiki-style editing of posts with revision history tracking.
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
        // Register wiki routes
        $api->addRoute('GET', '/wiki/{threadId}', function ($matches) {
            return $this->handleWikiView($matches['threadId']);
        });

        $api->addRoute('POST', '/wiki/{threadId}/edit', function ($matches) {
            return $this->handleWikiEdit($matches['threadId']);
        });

        $api->addRoute('GET', '/wiki/{threadId}/history', function ($matches) {
            return $this->handleWikiHistory($matches['threadId']);
        });

        $api->addRoute('DELETE', '/wiki/{threadId}', function ($matches) {
            return $this->handleWikiDelete($matches['threadId']);
        });

        // Register event listeners
        $api->addEvent('wiki.post_edited', function ($data) {
            return $this->onWikiPostEdited($data);
        });

        $api->addEvent('wiki.post_created', function ($data) {
            return $this->onWikiPostCreated($data);
        });

        // Register permissions
        $api->addPermission('edit_wiki', 'Edit wiki pages');
        $api->addPermission('view_wiki_history', 'View wiki revision history');

        // Register assets
        $api->addAssets('css', '/assets/css/wiki-posts.css');
        $api->addAssets('js', '/assets/js/wiki-posts.js');
    }

    private function handleWikiView(string $threadId): array
    {
        return ['thread_id' => $threadId, 'action' => 'view', 'status' => 'ok'];
    }

    private function handleWikiEdit(string $threadId): array
    {
        return ['thread_id' => $threadId, 'action' => 'edit', 'status' => 'ok'];
    }

    private function handleWikiHistory(string $threadId): array
    {
        return ['thread_id' => $threadId, 'history' => [], 'action' => 'history'];
    }

    private function handleWikiDelete(string $threadId): array
    {
        return ['thread_id' => $threadId, 'action' => 'delete', 'status' => 'ok'];
    }

    private function onWikiPostEdited(array $data): array
    {
        return ['success' => true, 'event' => 'wiki.post_edited'];
    }

    private function onWikiPostCreated(array $data): array
    {
        return ['success' => true, 'event' => 'wiki.post_created'];
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/wiki-posts', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
