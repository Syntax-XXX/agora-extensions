<?php

namespace Agora\theme_high_contrast\Extension;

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
        // theme-high-contrast - Register routes, events, assets, permissions
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        // theme-high-contrast - No migrations to run
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
