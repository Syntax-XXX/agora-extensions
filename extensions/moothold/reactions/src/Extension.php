<?php

namespace Moothold\reactions\Extension;

use Moothold\Core\Database;
use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Moothold Reactions Extension
 * Allows users to add reactions (like, love, haha, wow, sad, thanks) to posts.
 * Data stored in agora_reactions table (JSON or SQL backend).
 */
class Extension implements ExtensionInterface
{
    private string $basePath;

    /** Reaction emojis keyed by type */
    private const EMOJIS = [
        'like'    => '👍',
        'love'    => '❤️',
        'haha'    => '😄',
        'wow'     => '😮',
        'sad'     => '😢',
        'thanks'  => '🙏',
    ];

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
        foreach (self::EMOJIS as $type => $emoji) {
            $api->addAdminSetting('reaction_type_' . $type, [
                'type' => 'text',
                'label' => $emoji . ' ' . $type,
                'default' => $type,
            ]);
        }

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
     * Get total reaction count for a post.
     */
    private function handleReactionCount(string $postId): array
    {
        $count = $this->getReactionCount((int)$postId);
        return ['post_id' => (int)$postId, 'count' => $count];
    }

    /**
     * Toggle a reaction on a post. If user already has this reaction type on this post, remove it.
     */
    private function handleToggleReaction(array $matches): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['moothold_user_id'] ?? null;
        if (!$userId) {
            http_response_code(401);
            return ['error' => 'Not logged in'];
        }

        if (!\validate_csrf($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            return ['error' => 'Invalid CSRF token'];
        }

        $postId = (int)($_POST['post_id'] ?? 0);
        if ($postId <= 0) {
            http_response_code(400);
            return ['error' => 'Missing post_id'];
        }

        $type = $_POST['type'] ?? '';
        if (!isset(self::EMOJIS[$type])) {
            http_response_code(400);
            return ['error' => 'Invalid reaction type'];
        }

        // Check if user already has this reaction on this post
        $existing = Database::getInstance()->select('agora_reactions', [], [
            'post_id' => $postId,
            'user_id' => (int)$userId,
            'type' => $type,
        ]);

        if ($existing) {
            // Remove the reaction
            Database::getInstance()->deleteWhere('agora_reactions', [
                'post_id' => $postId,
                'user_id' => (int)$userId,
                'type' => $type,
            ]);
            return ['action' => 'removed', 'type' => $type, 'count' => $this->getReactionCount($postId), 'counts' => $this->countsByType($postId)];
        }

        // Add the reaction
        Database::getInstance()->insert('agora_reactions', [
            'post_id' => $postId,
            'user_id' => (int)$userId,
            'type' => $type,
        ]);

        return ['action' => 'added', 'type' => $type, 'count' => $this->getReactionCount($postId), 'counts' => $this->countsByType($postId)];
    }

    /**
     * Get the list of users who reacted to a post (grouped by type).
     */
    private function handleReactionUsers(string $postId): array
    {
        $reactions = Database::getInstance()->select('agora_reactions', [], ['post_id' => (int)$postId]);
        $users = [];
        foreach ($reactions as $r) {
            $type = $r['type'] ?? '';
            if (!isset($users[$type])) {
                $users[$type] = [];
            }
            $users[$type][] = (int)$r['user_id'];
        }
        return ['post_id' => (int)$postId, 'users' => $users];
    }

    /**
     * Add reaction_count to post data during rendering.
     */
    private function onPostRendering(array $post): array
    {
        $postId = (int)($post['id'] ?? 0);
        $post['reaction_count'] = $this->getReactionCount($postId);
        $post['reactions'] = $this->countsByType($postId);
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $uid = (int)($_SESSION['moothold_user_id'] ?? 0);
        $mine = [];
        if ($uid > 0) {
            foreach (Database::getInstance()->select('agora_reactions', [], ['post_id' => $postId, 'user_id' => $uid]) as $r) {
                $mine[] = (string)($r['type'] ?? '');
            }
        }
        $post['reactions_mine'] = $mine;
        return $post;
    }

    private function onUserRegistered(array $user): void
    {
        // Log new user for analytics
    }

    /** Reaction counts per type (only types with count > 0). */
    private function countsByType(int $postId): array
    {
        $out = [];
        foreach (Database::getInstance()->select('agora_reactions', [], ['post_id' => $postId]) as $r) {
            $t = (string)($r['type'] ?? '');
            if ($t !== '') {
                $out[$t] = ($out[$t] ?? 0) + 1;
            }
        }
        return $out;
    }

    /**
     * Get total reaction count for a post.
     */
    private function getReactionCount(int $postId): int
    {
        $reactions = Database::getInstance()->select('agora_reactions', [], ['post_id' => $postId]);
        return count($reactions);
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
