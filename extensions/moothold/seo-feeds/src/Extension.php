<?php

declare(strict_types=1);

namespace Moothold\seo_feeds\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

class Extension implements ExtensionInterface
{
    public function register(Api $api): void
    {
        // Register routes
        $api->addRoutes([
            'GET /feed.xml' => function () {
                return [
                    'status' => 'success',
                    'message' => 'RSS latest feed endpoint',
                ];
            },
            'GET /category/{id}/feed.xml' => function (int $id) {
                return [
                    'status' => 'success',
                    'message' => "RSS feed for category {$id}",
                ];
            },
            'GET /sitemap.xml' => function () {
                return [
                    'status' => 'success',
                    'message' => 'Sitemap endpoint',
                ];
            },
            'GET /t/{id}-{slug}' => function (int $id, string $slug) {
                return [
                    'status' => 'success',
                    'message' => "Clean URL redirect for thread {$id}",
                ];
            },
        ]);

        // Register events
        $api->addEvents([
            'thread.created' => function (array $data) {
                return [
                    'status' => 'success',
                    'message' => 'Thread created handler',
                ];
            },
            'thread.updated' => function (array $data) {
                return [
                    'status' => 'success',
                    'message' => 'Thread updated handler',
                ];
            },
        ]);

        // Register permissions
        $api->addPermission('view_feeds');

        // Register assets
        $api->addAssets([
            'css' => [
                'seo-feeds' => 'assets/css/seo-feeds.css',
            ],
            'js' => [
                'seo-feeds' => 'assets/js/seo-feeds.js',
            ],
        ]);
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $migrationRunner = new MigrationRunner();
        $migrationRunner->runMigrations('migrations');
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
