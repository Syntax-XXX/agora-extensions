<?php

namespace Moothold\mentions\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;

/**
 * Moothold Mentions: "@username" in a thread or reply notifies that member (notification centre, type "mention")
 * and highlights the mention in the post text (assets/js/mentions.js).
 */
class Extension implements ExtensionInterface
{
    public const MAX_PER_POST = 10;

    public function register(Api $api): void
    {
        $api->addEvent('post.created', function ($row = [], $kind = 'reply') {
            return $this->onPostCreated((array)$row);
        });

        $api->addEvent('post.rendering', function ($post) {
            return $this->onPostRendering($post);
        });
    }

    /** Usernames mentioned in a text (unique, in order, max MAX_PER_POST). Code spans and blocks are ignored. */
    public static function extractMentions(string $text): array
    {
        $text = preg_replace('/```.*?```/s', ' ', $text);
        $text = preg_replace('/`[^`]*`/', ' ', (string)$text);
        preg_match_all('/(?<![A-Za-z0-9_@.\/-])@([A-Za-z0-9_][A-Za-z0-9_.-]{1,31})/', (string)$text, $m);
        $out = [];
        foreach ($m[1] as $name) {
            $name = rtrim($name, '.-');
            if (strlen($name) >= 2 && !isset($out[strtolower($name)])) { $out[strtolower($name)] = $name; }
            if (count($out) >= self::MAX_PER_POST) { break; }
        }
        return array_values($out);
    }

    /**
     * Link @mentions in HTML body text.
     * Replaces @username in TEXT nodes with <a class="mention" href="/u/NAME">@NAME</a>.
     * Does not modify content inside <a>, <code>, <pre> tags or tag attributes.
     * Trailing . or - on the name is stripped and left outside the link.
     */
    public static function linkMentions(string $html): string
    {
        // Split into text and tag parts, capturing the delimiters (tags).
        $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($parts === false || $parts === []) { return $html; }

        $openTags = ['a', 'code', 'pre'];
        $depth = 0;

        $result = [];
        foreach ($parts as $part) {
            // Check if this part is an HTML tag
            if ($part[0] === '<') {
                // Extract tag name from the opening tag
                if (preg_match('/^<\/?([a-zA-Z][a-zA-Z0-9]*)/', $part, $m)) {
                    $tagName = strtolower($m[1]);
                    // Closing tag decreases depth
                    if ($part[1] === '/') {
                        $depth--;
                    } else {
                        // Opening tag: increment depth if it's a tag we're protecting
                        if (in_array($tagName, $openTags, true)) {
                            $depth++;
                        }
                    }
                }
                $result[] = $part;
            } elseif ($depth > 0) {
                // Inside a protected tag — leave unchanged
                $result[] = $part;
            } else {
                // Text node outside protected tags — process mentions
                $result[] = self::linkMentionsInText($part);
            }
        }
        return implode('', $result);
    }

    /**
     * Replace @username mentions in a plain text node with link HTML.
     */
    private static function linkMentionsInText(string $text): string
    {
        // Pattern matches @username; the negative lookbehind ensures we're not in the middle of a username
        $pattern = '/(?<![A-Za-z0-9_@.\/-])@([A-Za-z0-9_][A-Za-z0-9_.-]{1,31})/';
        return preg_replace_callback($pattern, function ($matches) {
            $name = $matches[1];
            // Strip trailing . or - and leave them outside the link
            $cleanName = rtrim($name, '.-');
            $suffix = substr($name, strlen($cleanName));
            $escapedName = htmlspecialchars($cleanName, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $escapedAt = htmlspecialchars('@', ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $escapedSuffix = htmlspecialchars($suffix, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return '<a class="mention" href="/u/' . $escapedName . '">' . $escapedAt . $escapedName . '</a>' . $escapedSuffix;
        }, $text);
    }

    private function onPostCreated(array $row): int
    {
        $text = (string)($row['content'] ?? '');
        if ($text === '' || !class_exists('Moothold\\Core\\Notifier')) { return 0; }
        $names = self::extractMentions($text);
        if (!$names) { return 0; }
        $byName = [];
        foreach (\Moothold\Core\Auth\User::all() as $u) { $byName[strtolower((string)$u->username)] = $u; }
        $db = \Moothold\Core\Database::getInstance();
        $threads = $db->select('threads', [], ['id' => (int)($row['thread_id'] ?? $row['id'] ?? 0)]);
        $threadId = (int)($row['thread_id'] ?? ($threads ? $threads[0]['id'] : ($row['id'] ?? 0)));
        $title = (string)($threads[0]['title'] ?? ($row['title'] ?? ''));
        $author = (string)($row['username'] ?? '');
        if ($author === '' && !empty($row['user_id'])) {
            $au = \Moothold\Core\Auth\User::findUserById((int)$row['user_id']);
            $author = $au ? (string)$au->username : 'Someone';
        }
        $n = 0;
        foreach ($names as $name) {
            $target = $byName[strtolower($name)] ?? null;
            if (!$target) { continue; }
            $ok = \Moothold\Core\Notifier::notify((int)$target->id, 'mention', (int)($row['user_id'] ?? 0), $threadId, (int)($row['id'] ?? 0), $author . ' mentioned you in "' . $title . '"');
            if ($ok) { $n++; }
        }
        return $n;
    }

    /**
     * Add mention links to body_html during rendering.
     */
    private function onPostRendering(array $post): array
    {
        $bodyHtml = $post['body_html'] ?? '';
        if ($bodyHtml !== '') {
            $post['body_html'] = self::linkMentions($bodyHtml);
        }
        return $post;
    }

    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}
