<?php

namespace Agora\flavor_intranet\Extension;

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
        // flavor-intranet - Register routes, events, assets, permissions
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        // flavor-intranet - No migrations to run
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
