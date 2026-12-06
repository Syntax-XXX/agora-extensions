<?php

namespace Moothold\lang_fr\Extension;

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
        // lang-fr - Register routes, events, assets, permissions
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        // lang-fr - No migrations to run
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
