<?php

namespace Moothold\bookmarks\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;
use RuntimeException;

/**
 * Moothold Bookmarks & Watch Extension
 * Bookmarks, watch/unwatch thread, follow category, notifications.
 */
class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    public function register(Api $api): void
    {
        // Register routes
        $api->addRoute('GET', '/bookmarks', function () {
            return ['bookmarks' => []];
        });

        $api->addRoute('POST', '/thread/{id}/bookmark', function ($matches) {
            return ['success' => true, 'thread_id' => $matches['id']];
        });

        $api->addRoute('DELETE', '/thread/{id}/unbookmark', function ($matches) {
            return ['success' => true, 'thread_id' => $matches['id']];
        });

        $api->addRoute('POST', '/thread/{id}/watch', function ($matches) {
            return ['success' => true, 'thread_id' => $matches['id']];
        });

        $api->addRoute('DELETE', '/thread/{id}/unwatch', function ($matches) {
            return ['success' => true, 'thread_id' => $matches['id']];
        });

        $api->addRoute('POST', '/category/{id}/follow', function ($matches) {
            return ['success' => true, 'category_id' => $matches['id']];
        });

        $api->addRoute('DELETE', '/category/{id}/unfollow', function ($matches) {
            return ['success' => true, 'category_id' => $matches['id']];
        });

        $api->addRoute('GET', '/notifications', function () {
            return ['notifications' => []];
        });

        // Register event listeners
        $api->addEvent('bookmark.created', function ($data) {
            return $data;
        });

        $api->addEvent('bookmark.uncreated', function ($data) {
            return $data;
        });

        $api->addEvent('watch.toggled', function ($data) {
            return $data;
        });

        $api->addEvent('category.followed', function ($data) {
            return $data;
        });

        $api->addEvent('category.unfollowed', function ($data) {
            return $data;
        });

        // Register permission
        $api->addPermission('bookmark_threads');

        // Register assets
        $api->addAssets('css', '/assets/css/bookmarks.css');
        $api->addAssets('js', '/assets/js/bookmarks.js');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/bookmarks', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
