<?php

namespace Moothold\post_voting\Extension;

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
        // Register routes (upvote alias for vote post up)
        $api->addRoute('POST', '/votes/{post_id}/up', function ($matches) {
            return ['action' => 'up', 'post_id' => $matches['post_id']];
        });

        $api->addRoute('POST', '/votes/{post_id}/down', function ($matches) {
            return ['action' => 'down', 'post_id' => $matches['post_id']];
        });

        $api->addRoute('POST', '/votes/{post_id}/undo', function ($matches) {
            return ['action' => 'undo', 'post_id' => $matches['post_id']];
        });

        $api->addRoute('GET', '/threads', function ($matches) {
            return ['threads' => [], 'sort' => 'votes'];
        });

        // Register events
        $api->addEvent('vote.cast', function ($voteData) {
            return ['event' => 'vote.cast', 'post_id' => $voteData['post_id']];
        });

        // Register permissions
        $api->addPermission('vote_posts', 'Vote on posts');

        // Register assets
        $api->addAssets('css', '/assets/css/post-voting.css');
        $api->addAssets('js', '/assets/js/post-voting.js');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $migrationRunner = new MigrationRunner('moothold/post-voting', __DIR__ . '/..', $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
