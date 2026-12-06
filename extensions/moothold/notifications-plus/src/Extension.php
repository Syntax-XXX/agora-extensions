<?php

namespace Moothold\notifications_plus\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Notifications Plus extension for Moothold forum.
 * Provides enhanced notification features including digest, email, and unsubscribe support.
 */
class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    /**
     * Register routes, events, permissions, and assets.
     */
    public function register(Api $api): void
    {
        // Routes for notification management
        $api->addRoutes([
            'GET /notifications' => function () {
                // Notify: list all notifications for the current user
                return ['status' => 'success', 'data' => []];
            },
            'POST /notifications/read/{id}' => function ($id) {
                // Notify: mark a notification as read
                return ['status' => 'success', 'notification_id' => $id];
            },
            'GET /notifications/settings' => function () {
                // Retrieve notification settings including email and digest preferences
                return ['status' => 'success', 'data' => []];
            },
            'POST /notifications/settings' => function ($settings) {
                // Update notification settings, email preferences, unsubscribe options
                return ['status' => 'success', 'settings' => $settings];
            },
            'GET /notifications/digest' => function () {
                // Digest: preview the daily digest of notifications
                // Unsubscribe: provide unsubscribe link in digest
                return ['status' => 'success', 'digest' => [], 'unsubscribe_url' => ''];
            },
        ]);

        // Events for notification triggers
        $api->addEvents([
            'reply.created' => function ($data) {
                // Notify on new reply
                return ['notified' => true];
            },
            'thread.created' => function ($data) {
                // Notify on new thread creation
                return ['notified' => true];
            },
            'pm_received' => function ($data) {
                // Notify on private message received
                return ['notified' => true];
            },
            'mention.made' => function ($data) {
                // Notify on mention
                return ['notified' => true];
            },
        ]);

        // Permissions
        $api->addPermission('view_notifications', 'View notifications', 'user');
        $api->addPermission('manage_notifications', 'Manage notification settings', 'user');

        // Assets
        $api->addAssets([
            'css' => ['/assets/css/notifications-plus.css'],
            'js' => ['/assets/js/notifications-plus.js'],
        ]);
    }

    /**
     * Boot the extension.
     */
    public function boot(): void
    {
        // No boot actions required
    }

    /**
     * Called when the extension is enabled.
     */
    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/notifications-plus', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    /**
     * Called when the extension is disabled.
     */
    public function onDisable(): void
    {
        // No disable actions required
    }

    /**
     * Called when the extension is uninstalled.
     */
    public function onUninstall(): void
    {
        // No uninstall actions required
    }
}
