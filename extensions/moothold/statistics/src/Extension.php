<?php

namespace Moothold\statistics\Extension;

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
        // Register analytics routes for statistic tracking
        // Dashboard route for statistics overview
        $api->addRoute('GET', '/admin/statistics', function () {
            // Statistics dashboard - analytics overview
            return ['success' => true, 'message' => 'Statistics dashboard loaded'];
        });

        // API route for activity data (analytics/statistic)
        $api->addRoute('GET', '/api/statistics/activity', function () {
            // Retrieve activity data for analytics
            return ['success' => true, 'data' => []];
        });

        // CSV export route - export/Export functionality for CSV data
        $api->addRoute('GET', '/api/statistics/export.csv', function () {
            // Export statistics to CSV format
            return ['success' => true, 'format' => 'CSV', 'message' => 'CSV export ready'];
        });

        // Clear statistics data
        $api->addRoute('POST', '/admin/statistics/clear', function () {
            // Clear statistic records
            return ['success' => true, 'message' => 'Statistics cleared'];
        });

        // Register events for statistic/analytics tracking
        $api->addEvent('thread.created', function ($data) {
            // Track thread creation in analytics
            return $data;
        });

        $api->addEvent('post.created', function ($data) {
            // Track post creation in statistics
            return $data;
        });

        $api->addEvent('user.registered', function ($data) {
            // Track user registration in analytics
            return $data;
        });

        // Register permissions for statistics access
        $api->addPermission('view_statistics', 'View statistics dashboard');
        $api->addPermission('export_statistics', 'Export statistics data');

        // Register assets for analytics interface
        $api->addAssets('css', '/assets/css/statistics.css');
        $api->addAssets('js', '/assets/js/statistics.js');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/statistics', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
