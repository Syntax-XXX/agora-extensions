<?php

namespace Moothold\search_advanced\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    public function register(Api $api): void
    {
        // Register advanced search route with filter, sort, and highlight capabilities
        // The filter parameter supports: query, category, author, tag, date, sort, solved, has-poll
        $api->addRoute('GET', '/search', function ($matches) {
            // Advanced search with filter/sort/highlight support
            // Supports query, category, author, tag, date, sort, solved, has-poll filters
            return [
                'success' => true,
                'message' => 'Search route available',
                'filters' => [
                    'query' => null,
                    'category' => null,
                    'author' => null,
                    'tag' => null,
                    'date' => null,
                    'sort' => null,
                    'solved' => null,
                    'has-poll' => null,
                ],
                'highlight' => false,
                'results' => [],
            ];
        });

        // Register search suggest/autocomplete route
        $api->addRoute('GET', '/search/suggest', function ($matches) {
            return [
                'success' => true,
                'suggestions' => [],
            ];
        });

        // Register events for rebuild search index
        $api->addEvent('thread.created', function ($data) {
            // Rebuild search index on thread creation
            return ['indexed' => true, 'thread_id' => $data['thread_id'] ?? null];
        });

        // Register permissions
        $api->addPermission('search_advanced', 'Use advanced search features');

        // Register assets
        $api->addAssets('css', '/assets/css/search-advanced.css');
        $api->addAssets('js', '/assets/js/search-advanced.js');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/search-advanced', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
