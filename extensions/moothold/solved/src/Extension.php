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

        $api->addRoute('POST', '/solved/{post_id}/mark', fn($m) => $this->mark((string)$m['post_id']));
        $api->addRoute('POST', '/solved/{post_id}/unmark', fn($m) => $this->unmark((string)$m['post_id']));
        $api->addRoute('GET', '/solved', fn() => $this->listSolved());

        $api->addEvent('post.rendering', function ($post) {
            try {
                $threadId = (int)($post['thread_id'] ?? 0);
                $thread = SolvedStore::forThread($threadId);
                if ($thread === null) {
                    return [];
                }
                $postId = (int)($thread['post_id'] ?? 0);
                if ($postId === $post['id']) {
                    return ['ext_after_html' => SolvedView::badge()];
                }

                $canMark = $this->canMark($thread);
                if ($canMark && $post['id'] !== $thread['post_id'] && $this->uid() > 0) {
                    return [
                        'ext_after_html' => SolvedView::markButton(
                            $post['id'], 
                            \csrf_token(), 
                            $postId === $post['id']
                        )
                    ];
                }
                return [];
            } catch (\Throwable $e) {
                return [];
            }
        });

        $api->addEvent('thread.blocks', function ($thread) {
            $solution = SolvedStore::forThread((int)$thread['id']);
            if ($solution === null) {
                return '';
            }
            return SolvedView::banner(
                (int)$thread['id'],
                (int)$solution['post_id'],
                \Moothold\Core\Auth\User::findUserById((int)$solution['user_id'])->username ?? 'Unknown',
                \strip_tags($solution['body'] ?? $solution['content'] ?? '')
            );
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

    private function canMark(array $thread): bool
    {
        $uid = $this->uid();
        if ($uid <= 0) {
            return false;
        }
        $threadId = (int)($thread['thread_id'] ?? 0);
        $postId = (int)($thread['post_id'] ?? 0);
        if ($threadId <= 0 || $postId <= 0) {
            return false;
        }
        return $uid === $thread['user_id'] || (function_exists('user_can') && user_can('moderate_posts')) || \Moothold\Core\Auth\AuthManager::is_admin();
    }

    private function mark(string $post_id): ?array
    {
        $this->guard();
        $post = SolvedStore::postRow((int)$post_id);
        if (!$post) {
            http_response_code(404);
            return ['error' => 'Post not found'];
        }
        $thread = SolvedStore::threadRow($post['thread_id']);
        if (!$thread) {
            http_response_code(404);
            return ['error' => 'Thread not found'];
        }

        if (!$this->canMark($thread)) {
            http_response_code(403);
            return ['error' => 'Not allowed'];
        }

        $firstPost = SolvedStore::firstPostInThread($post['thread_id']);
        if ($firstPost && $firstPost['id'] === $post['id']) {
            http_response_code(400);
            return ['error' => 'The first post cannot be the solution'];
        }

        SolvedStore::mark($thread['id'], $post['id'], $this->uid());
        return $this->respond(200, ['ok' => true, 'post_id' => $post['id']], $post['thread_id']);
    }

    private function unmark(string $post_id): ?array
    {
        $this->guard();
        $post = SolvedStore::postRow((int)$post_id);
        if (!$post) {
            http_response_code(404);
            return ['error' => 'Post not found'];
        }
        $thread = SolvedStore::threadRow($post['thread_id']);
        if (!$thread) {
            http_response_code(404);
            return ['error' => 'Thread not found'];
        }

        if (!SolvedStore::isSolution($post['thread_id'], $post['id'])) {
            http_response_code(404);
            return ['error' => 'Solution not found'];
        }

        SolvedStore::unmark($thread['id']);
        return $this->respond(200, ['ok' => true], $post['thread_id']);
    }

    private function listSolved(): ?array
    {
        $threadIds = SolvedStore::solvedThreadIds();
        $threads = [];
        foreach ($threadIds as $threadId) {
            $thread = SolvedStore::threadRow($threadId);
            if ($thread) {
                $threads[] = [
                    'id' => $thread['id'],
                    'title' => $thread['title']
                ];
            }
        }

        if ($this->wantsJson()) {
            return ['threads' => $threads];
        }
        return SolvedView::listPage($threads);
    }

    private function wantsJson(): bool
    {
        return $_SERVER['HTTP_ACCEPT'] ?? '' === 'application/json' || ilter_input(INPUT_SERVER, 'HTTP_ACCEPT', FILTER_SANITIZE_STRING) === 'application/json';
    }

    private function respond(int $code, array $data, ?int $threadId = null): array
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

    private function guard(): void
    {
        $uid = $this->uid();
        if ($uid <= 0) {
            http_response_code(401);
            return;
        }
        if (!\validate_csrf()) {
            http_response_code(403);
            return;
        }
    }
}