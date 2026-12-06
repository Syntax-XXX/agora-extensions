<?php

namespace Moothold\announcements\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Moothold Announcements Extension
 * Manages announcement/Announcement banners, group/Group targeting,
 * and dismiss/Dismiss functionality for forum-wide announcements.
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
        // GET /announcements — list announcements
        $api->addRoute('GET', '/announcements', function ($matches) {
            return $this->handleListAnnouncements();
        });

        // POST /announcements/dismiss — dismiss a banner
        $api->addRoute('POST', '/announcements/dismiss', function ($matches) {
            return $this->handleDismissBanner();
        });

        // POST /admin/announcements — create announcement (admin only)
        $api->addRoute('POST', '/admin/announcements', function ($matches) {
            return $this->handleCreateAnnouncement();
        });

        // Register event listeners
        $api->addEvent('announcement.created', function ($announcement) {
            return $this->onAnnouncementCreated($announcement);
        });

        $api->addEvent('announcement.dismissed', function ($dismiss) {
            return $this->onAnnouncementDismissed($dismiss);
        });

        // Register permissions
        $api->addPermission('manage_announcements', 'Manage announcements (create, edit, delete)');
        $api->addPermission('view_announcements', 'View announcements and banners');

        // Register assets
        $api->addAssets('css', '/assets/css/announcements.css');
        $api->addAssets('js', '/assets/js/announcements.js');
    }

    private function handleListAnnouncements(): array
    {
        // announcement/Announcement listing stub
        return [
            'status' => 'success',
            'message' => 'Announcements list endpoint reached'
        ];
    }

    private function handleDismissBanner(): array
    {
        // banner/Banner dismiss stub
        return [
            'status' => 'success',
            'message' => 'Banner dismissed successfully'
        ];
    }

    private function handleCreateAnnouncement(): array
    {
        // group/Group-targeted announcement creation stub
        return [
            'status' => 'success',
            'message' => 'Announcement created successfully'
        ];
    }

    private function onAnnouncementCreated(array $announcement): array
    {
        // announcement/Announcement event handler stub
        return $announcement;
    }

    private function onAnnouncementDismissed(array $dismiss): array
    {
        // banner/Banner dismiss event handler stub
        return $dismiss;
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/announcements', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
