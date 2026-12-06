<?php

namespace Agora\pwa\Extension;

use Agora\Extension\Api;
use Agora\Extension\ExtensionInterface;
use Agora\Extension\MigrationRunner;

class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    public function register(Api $api): void
    {
        $api->addRoute('GET', '/pwa/manifest', [\Agora\pwa\Extension\Controller::class, 'manifest']);
        $api->addRoute('GET', '/pwa/sw.js', [\Agora\pwa\Extension\Controller::class, 'serviceWorker']);
        $api->addAssets('css', '/extensions/agora/pwa/assets/pwa.css');
        $api->addAssets('js', '/extensions/agora/pwa/assets/sw.js');
        $api->addEvent('forum.install', [\Agora\pwa\Extension\Service::class, 'onInstall']);
    }

    public function boot(): void
    {
    }


    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('agora/pwa', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
