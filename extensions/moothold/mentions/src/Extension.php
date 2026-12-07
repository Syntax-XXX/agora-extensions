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

    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}
