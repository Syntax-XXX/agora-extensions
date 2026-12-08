<?php

namespace Moothold\polls\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    public function register(Api $api): void
    {
        require_once __DIR__ . '/PollStore.php';
        require_once __DIR__ . '/PollView.php';

        $api->addRoute('POST', '/polls/{id}/vote', fn($m) => $this->handleVote((string)$m['id']));
        $api->addRoute('GET', '/polls/{id}/results', fn($m) => $this->handleResults((string)$m['id']));
        $api->addRoute('POST', '/polls/{id}/close', fn($m) => $this->handleClose((string)$m['id']));

        $api->addEvent('thread.form', fn() => PollView::formHtml($this->uid()));
        $api->addEvent('thread.created', function($thread) {
            $this->onThreadCreated((array)$thread);
        });
        $api->addEvent('thread.blocks', function ($thread) {
            $p = PollStore::findByThread((int)($thread['id'] ?? 0));
            return $p === null ? '' : PollView::blockHtml((int)$thread['id'], $this->uid(), $this->canClose($p));
        });

        $api->addPermission('create_poll', 'Create polls');
        $api->addAssets('css', '/assets/css/polls.css');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $migrationRunner = new MigrationRunner('moothold/polls', __DIR__ . '/..', $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }

    private function uid(): int
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        return (int)($_SESSION['moothold_user_id'] ?? 0);
    }

    private function canClose(array $poll): bool
    {
        $uid = $this->uid();
        return $uid > 0 && ($uid === (int)$poll['created_by'] || (function_exists('user_can') && \user_can('moderate_posts')) || \Moothold\Core\Auth\AuthManager::is_admin());
    }

    private function wantsJson(): bool
    {
        return str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') || !empty($_SERVER['HTTP_X_REQUESTED_WITH']);
    }

    private function respond(int $code, array $data, ?int $threadId = null): ?array
    {
        if ($this->wantsJson()) {
            http_response_code($code);
            return $data;
        }
        if ($threadId !== null && $code < 400) {
            header('Location: /t/' . $threadId);
            return null;
        }
        http_response_code($code);
        echo htmlspecialchars((string)($data['error'] ?? 'OK'), ENT_QUOTES);
        return null;
    }

    /** Common guard for POST handlers: login + CSRF + poll lookup. @return array{0:?int,1:?array,2:?array} [uid, poll, errorResponse] */
    private function guard(string $id): array
    {
        $uid = $this->uid();
        if ($uid === 0) return [0, null, $this->respond(401, ['error' => 'Not logged in']) ?? []];
        if (!\validate_csrf((string)($_POST['csrf_token'] ?? ''))) return [$uid, null, $this->respond(403, ['error' => 'Invalid CSRF token']) ?? []];
        $poll = PollStore::find((int)$id);
        if ($poll === null) return [$uid, null, $this->respond(404, ['error' => 'Poll not found']) ?? []];
        return [$uid, $poll, null];
    }

    public function handleVote(string $id): ?array
    {
        [$uid, $poll, $err] = $this->guard($id);
        if ($err !== null) return $err ?: null;
        $code = PollStore::vote((int)$id, $uid, array_map('intval', (array)($_POST['option'] ?? [])));
        $map = ['notfound' => [404, 'Poll not found'], 'closed' => [409, 'Poll is closed'], 'already' => [409, 'You already voted'],
                'invalid' => [400, 'Invalid option'], 'toomany' => [400, 'Too many options']];
        if ($code !== null) {
            return $this->respond($map[$code][0] ?? 400, ['error' => $map[$code][1] ?? 'Error']);
        }
        return $this->respond(200, ['ok' => true] + PollStore::counts((int)$id) + ['mine' => PollStore::userVotes((int)$id, $uid)], (int)$poll['thread_id']);
    }

    public function handleResults(string $id): ?array
    {
        $poll = PollStore::find((int)$id);
        if ($poll === null) {
            http_response_code(404);
            return ['error' => 'Poll not found'];
        }
        $uid = $this->uid();
        $open = PollStore::isOpen($poll);
        if ($open && !($uid > 0 && (PollStore::userVotes((int)$id, $uid) || $uid === (int)$poll['created_by']))) {
            http_response_code(403);
            return ['error' => 'Vote first to see results'];
        }
        return PollStore::counts((int)$id) + ['closed' => !$open];
    }

    public function handleClose(string $id): ?array
    {
        [$uid, $poll, $err] = $this->guard($id);
        if ($err !== null) return $err ?: null;
        if (!$this->canClose($poll)) {
            return $this->respond(403, ['error' => 'Not allowed']);
        }
        PollStore::close((int)$id);
        return $this->respond(200, ['ok' => true, 'closed' => true], (int)$poll['thread_id']);
    }

    private function onThreadCreated(array $thread): void
    {
        $threadId = (int)($thread['id'] ?? 0);
        if ($threadId <= 0 || $this->uid() <= 0) return;
        $parsed = PollStore::parseForm($_POST);
        if ($parsed !== null) {
            try {
                PollStore::create($threadId, $this->uid(), $parsed);
            } catch (\Throwable $e) {
                error_log('polls: ' . $e->getMessage());
            }
        }
    }
}
