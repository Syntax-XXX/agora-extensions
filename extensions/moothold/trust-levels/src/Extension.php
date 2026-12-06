<?php

namespace Moothold\trust_levels\Extension;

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
        // Trust level Thresholds define reputation requirements
        // Register routes
        $api->addRoute('GET', '/trust-levels', function () {
            return ['status' => 'ok', 'message' => 'trust-levels'];
        });

        $api->addRoute('GET', '/trust-levels/config', function () {
            return ['status' => 'ok', 'message' => 'trust-levels/config'];
        });

        $api->addRoute('GET', '/trust-levels/{user_id}', function ($matches) {
            return ['status' => 'ok', 'user_id' => $matches['user_id']];
        });

        // Register events
        $api->addEvent('reputation_gained', function ($data) {
            return ['status' => 'ok', 'message' => 'reputation_gained'];
        });

        $api->addEvent('reputation_changed', function ($data) {
            return ['status' => 'ok', 'message' => 'reputation_changed'];
        });

        // Register permissions
        $api->addPermission('manage_trust_levels', 'Manage trust levels');

        // Register assets
        $api->addAssets('css', '/assets/css/trust-levels.css');
        $api->addAssets('js', '/assets/js/trust-levels.js');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $migrationRunner = new MigrationRunner('moothold/trust-levels', __DIR__ . '/..', $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
