<?php

declare(strict_types=1);

namespace Agora\drafts\Extension;

use Agora\Extension\Api;
use Agora\Extension\ExtensionInterface;
use Agora\Extension\MigrationRunner;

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
        $migrationRunner = new MigrationRunner('agora/drafts', $extensionPath, $basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
