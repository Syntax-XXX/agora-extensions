<?php

namespace Moothold\tags\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;
use RuntimeException;

class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    public function register(Api $api): void
    {
        // Tag limit: max 5 tags per thread
        // Register routes
        $api->addRoute('GET', '/tags', function () {
            return ['tags' => []];
        });

        $api->addRoute('GET', '/tags/{slug}', function ($matches) {
            return ['slug' => $matches['slug']];
        });

        $api->addRoute('GET', '/threads', function ($matches) {
            return ['threads' => [], 'tag' => $matches['tag'] ?? null];
        });

        $api->addRoute('POST', '/threads/{id}/tags/add', function ($matches) {
            return ['thread_id' => $matches['id']];
        });

        $api->addRoute('POST', '/threads/{id}/tags/remove', function ($matches) {
            return ['thread_id' => $matches['id']];
        });

        // Register events
        $api->addEvent('tag.added_to_thread', function ($data) {
            return $data;
        });

        // Register permissions
        $api->addPermission('manage_tags', 'Manage tags');

        // Register assets
        $api->addAssets('css', '/assets/css/tags.css');
        $api->addAssets('js', '/assets/js/tags.js');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/tags', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
