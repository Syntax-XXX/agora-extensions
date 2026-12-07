<?php

namespace Moothold\anti_spam\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;

class Extension implements ExtensionInterface
{
    public const FLOOD_SECONDS = 15;
    public const MAX_LINKS = 5;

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
        // Register event listener for post validation
        $api->addEvent('post.validate', function ($text = '', $user = []) {
            return $this->validate((string)$text, (array)$user);
        });
    }

    public function validate(string $text, array $user): string
    {
        // Skip spam checks for admins and moderators
        if (in_array($user['role'] ?? '', ['admin', 'moderator'], true)) {
            return '';
        }

        try {
            // 1. Load config once at the start of validate()
            $cfgFile = (defined('MOOTHOLD_ROOT') ? MOOTHOLD_ROOT : getcwd()) . '/storage/config/anti-spam.json';
            $config = is_file($cfgFile) ? (json_decode((string)file_get_contents($cfgFile), true) ?: []) : [];
            $floodSeconds = (int)($config['flood_seconds'] ?? self::FLOOD_SECONDS);
            $maxLinks = (int)($config['max_links'] ?? self::MAX_LINKS);
            $blockedDomains = (array)($config['blocked_domains'] ?? []);

            // 2. Flood check: user posting too fast
            $rows = \Moothold\Core\Database::getInstance()->select('posts', [], ['user_id' => (int)$user['id']]);
            $latestPostTime = 0;
            foreach ($rows as $r) {
                $timestamp = strtotime($r['created_at'] ?? '');
                if ($timestamp > $latestPostTime) {
                    $latestPostTime = $timestamp;
                }
            }
            $timeSinceLastPost = time() - $latestPostTime;
            if ($timeSinceLastPost < $floodSeconds && (int)($user['post_count'] ?? 0) < 20) {
                return 'You are posting too fast. Please wait a few seconds.';
            }

            // 3. Skip flood check if user has no posts
            if ($latestPostTime === 0) {
                // Proceed to link and domain checks
            }

            // 4. Duplicate check: identical content in last 600 seconds
            $timeThreshold = time() - 600;
            $rows = \Moothold\Core\Database::getInstance()->select('posts', [], ['user_id' => (int)$user['id']]);
            $duplicateFound = false;
            foreach ($rows as $r) {
                $timestamp = strtotime($r['created_at'] ?? '');
                if ($timestamp < $timeThreshold) {
                    continue;
                }
                if (trim($r['content']) === trim($text)) {
                    $duplicateFound = true;
                    break;
                }
            }
            if ($duplicateFound) {
                return 'This post is a duplicate of a previous one.';
            }

            // 5. Link count check
            $linkCount = self::linkCount($text);
            if ($linkCount > $maxLinks) {
                return 'Too many links in one post.';
            }

            // 6. Blocked domains check
            if ($blockedDomains) {
                $domain = self::blockedDomain($text, $blockedDomains);
                if ($domain) {
                    return 'Links to ' . $domain . ' are not allowed.';
                }
            }

            return '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function linkCount(string $text): int
    {
        return preg_match_all('~https?://~i', $text);
    }

    public static function blockedDomain(string $text, array $blocked): ?string
    {
        $text = trim($text);
        $matches = [];
        preg_match_all('~https?://[^\s/<>"\')]+~i', $text, $matches);
        foreach ($matches[0] as $url) {
            $host = strtolower((string)parse_url($url, PHP_URL_HOST));
            foreach ($blocked as $d) {
                $d = strtolower($d);
                if ($host === $d || str_ends_with($host, '.' . $d)) {
                    return $d;
                }
            }
        }
        return null;
    }

    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}