<?php

declare(strict_types=1);

namespace Moothold\drafts\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

class Extension implements ExtensionInterface
{
    public function register(Api $api): void
    {
        // Routes
        $api->addRoutes([
            'GET'     => [
                '/drafts' => function () {
                    return ['success' => true, 'data' => []];
                },
            ],
            'POST'    => [
                '/drafts/save' => function () {
                    return ['success' => true, 'data' => []];
                },
            ],
            'DELETE'  => [
                '/drafts/{id}' => function (int $id) {
                    return ['success' => true, 'data' => []];
                },
            ],
        ]);

        // Events
        $api->addEvents([
            'draft.saved' => function () {
                return [];
            },
            'draft.deleted' => function () {
                return [];
            },
        ]);

        // Permissions
        $api->addPermission('manage_drafts');

        // Assets
        $api->addAssets([
            'css' => ['assets/css/drafts.css'],
            'js'  => ['assets/js/drafts.js'],
        ]);
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $basePath = __DIR__ . '/../../..';
        $migrationRunner = new MigrationRunner('moothold/drafts', $extensionPath, $basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
