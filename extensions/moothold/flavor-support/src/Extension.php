<?php

namespace Moothold\flavor_support\Extension;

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
        // flavor-support - Register routes, events, assets, permissions
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        // flavor-support - No migrations to run
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
