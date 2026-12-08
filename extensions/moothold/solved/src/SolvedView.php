<?php

namespace Moothold\solved\Extension;

final class SolvedView
{
    public static function markButton(int $postId, string $csrf, bool $isSolution): string
    {
        $action = $isSolution ? '/unmark' : '/solved/{postId}/mark';
        $label = $isSolution ? 'Unmark solution' : 'Mark as solution';
        $esc = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        return '<form method="post" class="solved-form" action="' . $action . '">
    <input type="hidden" name="csrf_token" value="' . $csrf . '">
    <button class="post-action-btn solved-btn" type="submit">' . $label . '</button>
</form>';
    }

    public static function badge(): string
    {
        $esc = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        return '<span id="solution" class="solved-badge">✓ Solution</span>';
    }

    public static function banner(int $threadId, int $postId, string $author, string $excerpt): string
    {
        $esc = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        return '<aside class="solved-answer" data-post-id="' . $postId . '">
    <strong>Solved</strong> — answer by ' . $esc($author) . ': ' . $esc($excerpt) . ' <a href="/t/' . $threadId . '#solution">Go to solution</a>
</aside>';
    }

    public static function listPage(array $threads): string
    {
        $esc = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $output = '<main class="solved-list"><h1>Solved threads</h1><ul>';
        if (empty($threads)) {
            $output .= '<p>No solved threads yet.</p>';
        } else {
            foreach ($threads as $thread) {
                $output .= '<li><a href="/t/' . $thread['id'] . '"> ' . $thread['title'] . '</a></li>';
            }
        }
        $output .= '</ul></main>';
        return $output;
    }
}
