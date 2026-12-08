<?php

namespace Moothold\polls\Extension;

require_once __DIR__.'/PollStore.php';

final class PollView
{
    public static function formHtml(int $uid): string
    {
        if ($uid === 0) {
            return '';
        }

        return '<fieldset class="poll-form">
<legend>Poll (optional)</legend>
<link rel="stylesheet" href="/ext-assets/moothold/polls/css/polls.css">
<label for="poll_question">Question</label>
<input type="text" class="form-control" id="poll_question" name="poll_question" maxlength="200">
<label for="poll_options">Options, one per line (2-10)</label>
<textarea class="form-control" id="poll_options" name="poll_options" rows="4"></textarea>
<label class="poll-check" for="poll_multiple">
<input type="checkbox" id="poll_multiple" name="poll_multiple" value="1"> Allow multiple answers
</label>
<label for="poll_end">Ends (optional)</label>
<input type="datetime-local" class="form-control" id="poll_end" name="poll_end">
</fieldset>';
    }

    public static function blockHtml(int $threadId, int $uid, bool $canClose): string
    {
        $poll = PollStore::findByThread($threadId);
        if ($poll === null) {
            return '';
        }

        $open = PollStore::isOpen($poll);
        $mine = $uid > 0 ? PollStore::userVotes($poll['id'], $uid) : [];
        $showResults = !$open || !empty($mine);
        $c = PollStore::counts($poll['id']);
        $esc = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $id = (int)$poll['id'];

        $output = '<link rel="stylesheet" href="/ext-assets/moothold/polls/css/polls.css">
<section class="poll" data-poll-id="' . $id . '" data-results="' . ($showResults ? '1' : '0') . '" aria-labelledby="poll-q-' . $id . '">
<h3 class="poll-q" id="poll-q-' . $id . '">' . $esc($poll['question']) . '</h3>';

        if ($showResults) {
            foreach (array_column($poll['options'], 'text', 'id') as $optId => $optText) {
                $count = $c['counts'][$optId] ?? 0;
                $total = $c['total'];
                $percentage = round(100 * $count / max(1, $total));
                $mineClass = in_array($optId, $mine) ? ' mine' : '';
                $output .= '<div class="poll-bar' . $mineClass . '">
<span class="poll-fill" style="width:' . $percentage . '%"></span>
<span>' . $esc($optText) . '</span>
<span>' . $count . ' (' . $percentage . '%)</span>
</div>';
            }
        } else if ($uid > 0 && $open) {
            $csrf = function_exists('csrf_field') ? (function() {
                ob_start();
                csrf_field();
                $output = ob_get_clean();
                return $output !== '' ? $output : (string)csrf_field();
            })() : '';

            $output .= '<form method="post" action="/polls/' . $id . '/vote">
' . $csrf . '
';

            foreach (array_column($poll['options'], 'text', 'id') as $optId => $optText) {
                $type = (int)$poll['multiple_choice'] === 0 ? 'radio' : 'checkbox';
                $output .= '<label class="poll-opt">
<input type="' . $type . '" name="option[]" value="' . $optId . '"> ' . $esc($optText) . '
</label>';
            }

            $output .= '<div class="poll-actions">
<button class="btn btn-primary" type="submit">Vote</button>
</div>
</form>';
        } else if ($uid === 0 && $open) {
            foreach (array_column($poll['options'], 'text', 'id') as $optId => $optText) {
                $output .= '<div class="poll-opt">' . $esc($optText) . '</div>';
            }
            $output .= '<p class="poll-meta"><a href="/login">Log in</a> to vote.</p>';
        }

        $total = $c['total'] ?? 0;
        $state = !$open ? 'Closed' : ($poll['end_date'] ? 'Closes ' . $poll['end_date'] : 'Open');
        $output .= '<p class="poll-meta">' . $total . ($total === 1 ? ' voter' : ' voters') . ' · ' . $state . '</p>';

        if ($open && $canClose) {
            $csrf = function_exists('csrf_field') ? (function() {
                ob_start();
                csrf_field();
                $output = ob_get_clean();
                return $output !== '' ? $output : (string)csrf_field();
            })() : '';
            $output .= '<form class="poll-actions" method="post" action="/polls/' . $id . '/close">
' . $csrf . '
<button class="btn btn-secondary" type="submit">Close poll</button>
</form>';
        }

        return $output;
    }
}
