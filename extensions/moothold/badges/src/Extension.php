<?php

namespace Moothold\badges\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Moothold Badges Extension
 * Automatic badges (first post, 10/100 posts, first solution, 1 year member, popular post) + manual badges, leaderboard.
 */
class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    public function register(Api $api): void
    {
        // Register routes
        $api->addRoute('GET', '/badges', function () {
            return $this->handleBadgeIndex();
        });

        $api->addRoute('GET', '/badges/leaderboard', function () {
            return $this->handleLeaderboard();
        });

        $api->addRoute('GET', '/user/{userId}/badges', function ($matches) {
            return $this->handleUserBadges($matches['userId']);
        });

        $api->addRoute('GET', '/thread/{threadId}', function ($matches) {
            return $this->handleViewThread($matches['threadId']);
        });

        // Register event listeners
        $api->addEvent('post.created', function ($post) {
            return $this->onPostCreated($post);
        });

        $api->addEvent('solution.marked', function ($data) {
            return $this->onSolutionMarked($data);
        });

        $api->addEvent('reaction.given', function ($data) {
            return $this->onReactionGiven($data);
        });

        $api->addEvent('user.registered', function ($user) {
            return $this->onUserRegistered($user);
        });

        // Register permissions
        $api->addPermission('view_badges', 'View badges');
        $api->addPermission('assign_badges', 'Assign badges manually (moderator)');

        // Register assets
        $api->addAssets('css', '/assets/css/badges.css');
        $api->addAssets('js', '/assets/js/badges.js');
    }

    private function handleBadgeIndex(): array
    {
        return ['badges' => [
            ['id' => 'first_post', 'name' => 'First Post', 'description' => 'Posted your first message', 'icon' => 'pencil'],
            ['id' => 'post_10', 'name' => 'Regular', 'description' => 'Posted 10 messages', 'icon' => 'message'],
            ['id' => 'post_100', 'name' => 'Veteran', 'description' => 'Posted 100 messages', 'icon' => 'trophy'],
            ['id' => 'first_solution', 'name' => 'Helper', 'description' => 'Provided a solution', 'icon' => 'check'],
            ['id' => 'year_member', 'name' => 'Loyal Member', 'description' => 'Member for 1 year', 'icon' => 'calendar'],
            ['id' => 'popular_post', 'name' => 'Popular Post', 'description' => 'Received 10+ reactions', 'icon' => 'star'],
        ]];
    }

    private function handleLeaderboard(): array
    {
        return ['leaderboard' => []];
    }

    private function handleUserBadges(string $userId): array
    {
        return ['user_id' => $userId, 'badges' => []];
    }

    private function handleViewThread(string $threadId): array
    {
        return ['thread_id' => $threadId, 'posts' => []];
    }

    private function onPostCreated(array $post): array
    {
        $post['badges'] = $this->checkBadges($post['user_id'], 'post_created');
        return $post;
    }

    private function onSolutionMarked(array $data): array
    {
        return $data;
    }

    private function onReactionGiven(array $data): array
    {
        return $data;
    }

    private function onUserRegistered(array $user): array
    {
        return $user;
    }

    private function checkBadges(string $userId, string $event): array
    {
        return [];
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/badges', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
