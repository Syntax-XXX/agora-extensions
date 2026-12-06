<?php

namespace Moothold\private_messages\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;
use RuntimeException;

/**
 * Moothold Private Messages Extension
 * 1:1 and group conversations (max 10), unread state, leave, block user.
 */
class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    /**
     * Register routes, events, assets, permissions.
     */
    public function register(Api $api): void
    {
        // Register routes
        $api->addRoute('GET', '/messages', function () {
            return ['messages' => []];
        });

        $api->addRoute('POST', '/messages/send', function () {
            return ['success' => true, 'message_id' => 0];
        });

        $api->addRoute('GET', '/messages/conversations', function () {
            return ['conversations' => []];
        });

        $api->addRoute('POST', '/messages/{id}/read', function ($matches) {
            return ['success' => true, 'id' => $matches['id']];
        });

        // Register event listeners
        $api->addEvent('message.sent', function ($message) {
            return $message;
        });

        $api->addEvent('user.login', function ($user) {
            return $user;
        });

        // Register permissions
        $api->addPermission('send_messages', 'Send private messages');

        // Register assets
        $api->addAssets('css', '/assets/css/private-messages.css');
        $api->addAssets('js', '/assets/js/private-messages.js');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/private-messages', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
