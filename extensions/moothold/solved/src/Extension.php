<?php

namespace Moothold\solved\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;
use RuntimeException;

class Extension implements ExtensionInterface
{
    /**
     * @var string
     */
    private $basePath;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    /**
     * Register routes, events, permissions, and assets
     */
    public function register(Api $api): void
    {
        // Register routes
        $api->addRoute('POST', '/solved/{post_id}/mark', [$this, 'markSolution']);
        $api->addRoute('POST', '/solved/{post_id}/unmark', [$this, 'unmarkSolution']);
        $api->addRoute('GET', '/threads?filter=solved', [$this, 'solvedThreads']);

        // Register events
        $api->addEvent('solution_marked', [$this, 'onSolutionMarked']);

        // Register permissions
        $api->addPermission('mark_solution', 'Mark a solution');
        $api->addPermission('unmark_solution', 'Unmark a solution');

        // Register assets
        $api->addAssets('css', '/assets/css/solved.css');
        $api->addAssets('js', '/assets/js/solved.js');
    }

    /**
     * Boot the extension
     */
    public function boot(): void
    {
    }

    /**
     * Called when the extension is enabled
     */
    public function onEnable(): void
    {
        $migrationRunner = new MigrationRunner(
            'moothold/solved',
            $this->basePath,
            $this->basePath
        );
        $migrationRunner->migrateUp();
    }

    /**
     * Called when the extension is disabled
     */
    public function onDisable(): void
    {
    }

    /**
     * Called when the extension is uninstalled
     */
    public function onUninstall(): void
    {
    }

    /**
     * Mark a solution handler
     */
    public function markSolution(array $params): array
    {
        return ['status' => 'success', 'message' => 'Solution marked'];
    }

    /**
     * Unmark a solution handler
     */
    public function unmarkSolution(array $params): array
    {
        return ['status' => 'success', 'message' => 'Solution unmarked'];
    }

    /**
     * Solved threads handler
     */
    public function solvedThreads(array $params): array
    {
        return ['status' => 'success', 'threads' => []];
    }

    /**
     * Solution marked event handler
     */
    public function onSolutionMarked(array $data): void
    {
    }
}
