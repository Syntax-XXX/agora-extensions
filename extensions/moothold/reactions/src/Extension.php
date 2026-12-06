<?php

namespace Moothold\reactions\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Moothold Reactions Extension
 * Allows users to add reactions (like, love, haha, wow, sad, thanks) to posts.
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
        // Register reaction types
        $this->addReactionTypes($api);

        // Register routes
        $api->addRoute('GET', '/reactions/count/{postId}', function ($matches) {
            return $this->handleReactionCount($matches['postId']);
        });

        $api->addRoute('POST', '/reactions/toggle', function ($matches) {
            return $this->handleToggleReaction($matches);
        });

        $api->addRoute('GET', '/reactions/users/{postId}', function ($matches) {
            return $this->handleReactionUsers($matches['postId']);
        });

        // Register event listeners
        $api->addEvent('post.rendering', function ($post) {
            return $this->onPostRendering($post);
        });

        $api->addEvent('user.registered', function ($user) {
            return $this->onUserRegistered($user);
        });

        // Register permissions
        $api->addPermission('view_reactions', 'View reactions on posts');
        $api->addPermission('react', 'React to posts');

        // Register assets
        $api->addAssets('css', '/assets/css/reactions.css');
        $api->addAssets('js', '/assets/js/reactions.js');
    }

    /**
     * Register predefined reaction types.
     */
    private function addReactionTypes(Api $api): void
    {
        $reactionTypes = ['like', 'love', 'haha', 'wow', 'sad', 'thanks'];
        foreach ($reactionTypes as $type) {
            $api->addAdminSetting('reaction_type_' . $type, [
                'type' => 'text',
                'label' => $type,
                'default' => $type,
            ]);
        }
    }

    private function handleReactionCount(string $postId): array
    {
        return ['post_id' => $postId, 'count' => 0];
    }

    private function handleToggleReaction(array $matches): array
    {
        return ['success' => true, 'action' => 'toggled'];
    }

    private function handleReactionUsers(string $postId): array
    {
        return ['post_id' => $postId, 'users' => []];
    }

    private function onPostRendering(array $post): array
    {
        $post['reaction_count'] = 0;
        return $post;
    }

    private function onUserRegistered(array $user): void
    {
        // Log new user for analytics
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/reactions', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
