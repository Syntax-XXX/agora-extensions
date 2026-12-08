<?php

namespace Moothold\solved\Extension;

use Moothold\Core\Database;

/** Data layer of the solved extension (table agora_solutions: id, thread_id UNIQUE, post_id, marked_by, created_at). */
final class SolvedStore
{
    /** @return ?array{thread_id: int, post_id: int, marked_by: int, created_at: string} */
    public static function forThread(int $threadId): ?array
    {
        return Database::getInstance()->select('agora_solutions', [], ['thread_id' => $threadId])[0] ?? null;
    }

    /** @return void */
    public static function mark(int $threadId, int $postId, int $userId): void
    {
        Database::getInstance()->deleteWhere('agora_solutions', ['thread_id' => $threadId]);
        Database::getInstance()->insert('agora_solutions', [
            'thread_id' => $threadId,
            'post_id' => $postId,
            'marked_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return void */
    public static function unmark(int $threadId): void
    {
        Database::getInstance()->deleteWhere('agora_solutions', ['thread_id' => $threadId]);
    }

    /** @return array<int> */
    public static function solvedThreadIds(): array
    {
        $rows = Database::getInstance()->select('agora_solutions', [], []);
        usort($rows, fn($a, $b) => ((int)$b['id']) <=> ((int)$a['id']));
        return array_map(fn($r) => (int)$r['thread_id'], $rows);
    }

    /** @return ?array{id: int, title: string, user: string, content: string} */
    public static function postRow(int $postId): ?array
    {
        $row = Database::getInstance()->select('posts', [], ['id' => $postId])[0] ?? null;
        return $row ?? null;
    }

    /** @return ?array{id: int, title: string, user: string, content: string} */
    public static function threadRow(int $threadId): ?array
    {
        $row = Database::getInstance()->select('threads', [], ['id' => $threadId])[0] ?? null;
        return $row ?? null;
    }

    /** @return bool */
    public static function isSolution(int $threadId, int $postId): bool
    {
        $row = self::forThread($threadId);
        return $row !== null && (int)$row['post_id'] === $postId;
    }

    /** @return int */
    public static function firstPostId(int $threadId): int
    {
        $rows = Database::getInstance()->select('posts', [], ['thread_id' => $threadId]);
        $ids = array_column($rows, 'id');
        return count($ids) > 0 ? min($ids) : 0;
    }
}