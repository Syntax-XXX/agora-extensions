<?php

namespace Moothold\polls\Extension;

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
        // Poll: single or multiple choice, optional end date
        $api->addRoute('GET', '/polls/create', function () {
            return $this->handleCreatePoll();
        });

        // Poll supports multiple choice and end date (expiry)
        $api->addRoute('POST', '/polls/{id}/vote', function ($matches) {
            return ['action' => 'poll_vote', 'id' => $matches['id']];
        });

        $api->addRoute('GET', '/polls/{id}/results', function ($matches) {
            return ['action' => 'poll_results', 'id' => $matches['id']];
        });

        $api->addRoute('POST', '/polls/{id}/close', function ($matches) {
            return ['action' => 'poll_close', 'id' => $matches['id']];
        });

        $api->addEvent('poll.created', function ($data) {
            return $data;
        });

        $api->addEvent('poll.voted', function ($data) {
            return $data;
        });

        $api->addPermission('create_poll', 'Create polls');

        $api->addAssets([
            'css' => ['/assets/css/polls.css'],
            'js' => ['/assets/js/polls.js'],
        ]);
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/polls', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
