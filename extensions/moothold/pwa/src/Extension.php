<?php

namespace Moothold\pwa\Extension;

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
        $api->addRoute('GET', '/pwa/manifest', [\Moothold\pwa\Extension\Controller::class, 'manifest']);
        $api->addRoute('GET', '/pwa/sw.js', [\Moothold\pwa\Extension\Controller::class, 'serviceWorker']);
        $api->addAssets('css', '/extensions/moothold/pwa/assets/pwa.css');
        $api->addAssets('js', '/extensions/moothold/pwa/assets/sw.js');
        $api->addEvent('forum.install', [\Moothold\pwa\Extension\Service::class, 'onInstall']);
    }

    public function boot(): void
    {
    }


    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/pwa', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
