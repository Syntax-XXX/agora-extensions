<?php

namespace Moothold\polls\Extension;

use Moothold\Core\Database;

/** Data layer of the polls extension (JSON tables agora_polls / agora_poll_options / agora_poll_votes). */
final class PollStore
{
    /** @return array{question:string,options:string[],multiple:bool,end:?string}|null */
    public static function parseForm(array $post): ?array
    {
        $q = trim((string)($post['poll_question'] ?? ''));
        $q = mb_substr($q, 0, 200);
        $opts = [];
        foreach (preg_split('/\r?\n/', (string)($post['poll_options'] ?? '')) ?: [] as $line) {
            $line = mb_substr(trim($line), 0, 120);
            if ($line !== '' && !in_array($line, $opts, true)) {
                $opts[] = $line;
            }
        }
        $opts = array_slice($opts, 0, 10);
        if ($q === '' || count($opts) < 2) {
            return null;
        }
        $end = null;
        $raw = trim((string)($post['poll_end'] ?? ''));
        if ($raw !== '' && ($ts = strtotime($raw)) !== false) {
            $end = date('Y-m-d H:i:s', $ts);
        }
        return ['question' => $q, 'options' => $opts, 'multiple' => ($post['poll_multiple'] ?? '') === '1', 'end' => $end];
    }

    public static function create(int $threadId, int $userId, array $parsed): int
    {
        $db = Database::getInstance();
        $poll = $db->insert('agora_polls', [
            'thread_id' => $threadId,
            'question' => $parsed['question'],
            'multiple_choice' => !empty($parsed['multiple']) ? 1 : 0,
            'max_selections' => !empty($parsed['multiple']) ? count($parsed['options']) : 1,
            'end_date' => $parsed['end'] ?? null,
            'closed' => 0,
            'created_by' => $userId,
        ]);
        $pid = (int)($poll['id'] ?? 0);
        foreach (array_values($parsed['options']) as $pos => $text) {
            $db->insert('agora_poll_options', ['poll_id' => $pid, 'text' => $text, 'position' => $pos]);
        }
        return $pid;
    }

    public static function find(int $pollId): ?array
    {
        $db = Database::getInstance();
        $rows = $db->select('agora_polls', [], ['id' => $pollId]);
        if (!$rows) {
            return null;
        }
        $poll = $rows[0];
        $opts = $db->select('agora_poll_options', [], ['poll_id' => $pollId]);
        usort($opts, fn($a, $b) => ((int)($a['position'] ?? 0)) <=> ((int)($b['position'] ?? 0)));
        $poll['options'] = array_map(fn($o) => ['id' => (int)$o['id'], 'text' => (string)$o['text']], $opts);
        return $poll;
    }

    public static function findByThread(int $threadId): ?array
    {
        $rows = Database::getInstance()->select('agora_polls', [], ['thread_id' => $threadId]);
        return $rows ? self::find((int)$rows[0]['id']) : null;
    }

    public static function isOpen(array $poll): bool
    {
        return (int)($poll['closed'] ?? 0) === 0
            && (empty($poll['end_date']) || strtotime((string)$poll['end_date']) > time());
    }

    /** @return int[] */
    public static function userVotes(int $pollId, int $userId): array
    {
        $out = [];
        foreach (Database::getInstance()->select('agora_poll_votes', [], ['poll_id' => $pollId, 'user_id' => $userId]) as $v) {
            $out[] = (int)$v['option_id'];
        }
        return $out;
    }

    /** @return array{counts:array<int,int>,total:int} total = distinct voters */
    public static function counts(int $pollId): array
    {
        $counts = [];
        $users = [];
        foreach (Database::getInstance()->select('agora_poll_votes', [], ['poll_id' => $pollId]) as $v) {
            $o = (int)$v['option_id'];
            $counts[$o] = ($counts[$o] ?? 0) + 1;
            $users[(int)$v['user_id']] = true;
        }
        return ['counts' => $counts, 'total' => count($users)];
    }

    /** null = ok, else 'notfound'|'closed'|'already'|'invalid'|'toomany' */
    public static function vote(int $pollId, int $userId, array $optionIds): ?string
    {
        $poll = self::find($pollId);
        if ($poll === null) return 'notfound';
        if (!self::isOpen($poll)) return 'closed';
        if (self::userVotes($pollId, $userId)) return 'already';
        $ids = array_values(array_unique(array_map('intval', $optionIds)));
        $valid = array_column($poll['options'], 'id');
        if (!$ids || array_diff($ids, $valid)) return 'invalid';
        if (count($ids) > (int)($poll['max_selections'] ?? 1)) return 'toomany';
        $db = Database::getInstance();
        foreach ($ids as $o) {
            $db->insert('agora_poll_votes', ['poll_id' => $pollId, 'user_id' => $userId, 'option_id' => $o]);
        }
        return null;
    }

    public static function close(int $pollId): void
    {
        Database::getInstance()->update('agora_polls', ['closed' => 1], ['id' => $pollId]);
    }
}
