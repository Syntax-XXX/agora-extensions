<?php

namespace Moothold\solved\Extension;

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
        require_once __DIR__ . '/SolvedStore.php';
        require_once __DIR__ . '/SolvedView.php';

        $api->addRoute('POST', '/solved/{post_id}/mark', fn($m) => $this->handleMark((string)$m['post_id']));
        $api->addRoute('POST', '/solved/{post_id}/unmark', fn($m) => $this->handleUnmark((string)$m['post_id']));
        $api->addRoute('GET', '/solved', fn() => $this->handleList());

        $api->addEvent('post.rendering', function ($post) {
            try {
                $tid = (int)($post['thread_id'] ?? 0);
                $pid = (int)($post['id'] ?? 0);
                $thread = SolvedStore::threadRow($tid);
                if (!$thread || $pid <= 0) {
                    return [];
                }
                $html = '';
                if (SolvedStore::isSolution($tid, $pid)) {
                    $html .= SolvedView::badge();
                }
                if ($this->canMark($thread) && $pid !== SolvedStore::firstPostId($tid)) {
                    $html .= SolvedView::markButton($pid, \csrf_token(), SolvedStore::isSolution($tid, $pid));
                }
                return $html === '' ? [] : ['ext_after_html' => $html];
            } catch (\Throwable $e) {
                return [];
            }
        });

        $api->addEvent('thread.blocks', function ($thread) {
            $tid = (int)($thread['id'] ?? 0);
            $sol = SolvedStore::forThread($tid);
            if ($sol === null) {
                return '';
            }
            $p = SolvedStore::postRow((int)$sol['post_id']);
            if ($p === null) {
                return '';
            }
            $u = \Moothold\Core\Auth\User::findUserById((int)($p['user_id'] ?? 0));
            $author = $u ? (string)$u->username : (string)($p['author_name'] ?? 'Unknown');
            $text = trim(strip_tags((string)($p['body_html'] ?? $p['body'] ?? $p['content'] ?? '')));
            return SolvedView::banner($tid, (int)$sol['post_id'], $author, mb_substr($text, 0, 140));
        });

        $api->addPermission('mark_solution', 'Mark a solution');
        $api->addAssets('css', '/assets/css/solved.css');
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $migrationRunner = new MigrationRunner('moothold/solved', __DIR__ . '/..', $this->basePath);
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

    private function wantsJson(): bool
    {
        return $_SERVER['HTTP_ACCEPT'] ?? '' === 'application/json' || filter_input(INPUT_SERVER, 'HTTP_ACCEPT', FILTER_SANITIZE_STRING) === 'application/json';
    }

    private function respond(int $code, array $data, ?int $threadId = null): ?array
    {
        http_response_code($code);
        if ($threadId !== null) {
            if ($this->wantsJson()) {
                return ['ok' => true, 'post_id' => $data['post_id'] ?? 0];
            } else {
                header('Location: /t/' . $threadId . '#solution');
                return null;
            }
        }
        return ['ok' => true];
    }

    private function guardSolved(): ?array
    {
        $uid = $this->uid();
        if ($uid <= 0) {
            return $this->respond(401, ['error' => 'Not logged in']);
        }
        if (!\validate_csrf((string)($_POST['csrf_token'] ?? ''))) {
            return $this->respond(403, ['error' => 'Invalid CSRF token']);
        }
        return null;
    }

    public function handleMark(string $postId): ?array
    {
        $e = $this->guardSolved();
        if ($e !== null) {
            return $e;
        }

        $post = SolvedStore::postRow((int)$postId);
        if (!$post) {
            return $this->respond(404, ['error' => 'Post not found']);
        }

        $tid = (int)$post['thread_id'];
        $thread = SolvedStore::threadRow($tid);
        if (!$thread) {
            return $this->respond(404, ['error' => 'Thread not found']);
        }

        if (!$this->canMark($thread)) {
            return $this->respond(403, ['error' => 'Not allowed']);
        }

        if ((int)$post['id'] === SolvedStore::firstPostId($tid)) {
            return $this->respond(400, ['error' => 'The first post cannot be the solution']);
        }

        SolvedStore::mark($tid, (int)$post['id'], $this->uid());
        return $this->respond(200, ['ok' => true, 'post_id' => (int)$post['id']], $tid);
    }

    public function handleUnmark(string $postId): ?array
    {
        $e = $this->guardSolved();
        if ($e !== null) {
            return $e;
        }

        $post = SolvedStore::postRow((int)$postId);
        if (!$post) {
            return $this->respond(404, ['error' => 'Post not found']);
        }

        $tid = (int)$post['thread_id'];
        $thread = SolvedStore::threadRow($tid);
        if (!$thread) {
            return $this->respond(404, ['error' => 'Thread not found']);
        }

        if (!$this->canMark($thread)) {
            return $this->respond(403, ['error' => 'Not allowed']);
        }

        if (!SolvedStore::isSolution($tid, (int)$post['id'])) {
            return $this->respond(404, ['error' => 'Not the solution']);
        }

        SolvedStore::unmark($tid);
        return $this->respond(200, ['ok' => true], $tid);
    }

    public function handleList(): ?array
    {
        $list = [];
        foreach (SolvedStore::solvedThreadIds() as $id) {
            $t = SolvedStore::threadRow($id);
            if ($t) {
                $list[] = ['id' => (int)$t['id'], 'title' => (string)($t['title'] ?? '')];
            }
        }

        if ($this->wantsJson()) {
            return ['threads' => $list];
        }
        return SolvedView::listPage($list);
    }

    private function canMark(array $thread): bool
    {
        $uid = $this->uid();
        if ($uid <= 0) {
            return false;
        }
        return $uid === (int)($thread['user_id'] ?? 0) || (function_exists('user_can') && \user_can('moderate_posts')) || \Moothold\Core\Auth\AuthManager::is_admin();
    }
}