<?php
// Plain-text content files (content/*.txt) turned into safe HTML.
// Rules: lines starting with # are comments; web addresses become links; nothing else is special,
// so any text (including < & >) shows exactly as typed.
declare(strict_types=1);
if (!defined('DSQ')) { http_response_code(404); exit; }

/** Lines of a content file, without comments or trailing whitespace. Missing file = no lines. */
function content_lines(string $name): array
{
    $raw = @file_get_contents(CONTENT_DIR . '/' . $name);
    if ($raw === false) {
        return [];
    }
    $out = [];
    foreach (preg_split('/\R/', $raw) as $line) {
        $line = rtrim($line);
        if (strncmp($line, '#', 1) !== 0) {
            $out[] = $line;
        }
    }
    return $out;
}

/** Escape a line of text and turn http(s) addresses into links. */
function linkify(string $text): string
{
    $parts = preg_split('~(https?://[^\s<>"]+[^\s<>".,;:!?)\]])~i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $html = '';
    foreach ($parts as $i => $part) {
        $html .= ($i % 2 === 1)
            ? '<a href="' . h($part) . '">' . h($part) . '</a>'
            : h($part);
    }
    return $html;
}

/** notice.txt as HTML paragraphs ('' when the file is empty, so no banner shows). */
function render_notice(): string
{
    $paras = [];
    $cur = [];
    foreach (content_lines('notice.txt') as $line) {
        if (trim($line) === '') {
            if ($cur) { $paras[] = $cur; $cur = []; }
        } else {
            $cur[] = linkify(trim($line));
        }
    }
    if ($cur) { $paras[] = $cur; }
    $html = '';
    foreach ($paras as $p) {
        $html .= '<p>' . implode('<br>', $p) . "</p>\n";
    }
    return $html;
}

/**
 * history.txt as HTML: one list item per line. A line "== Title ==" starts a collapsed
 * section with that title (used for KI4SWY's original history).
 */
function render_history(): string
{
    $html = '';
    $items = '';
    $title = null;
    $flush = function () use (&$html, &$items, &$title): void {
        if ($items === '') { return; }
        $list = "<ul class=\"history\">\n$items</ul>\n";
        $html .= $title === null ? $list
               : '<details><summary>' . h($title) . "</summary>\n$list</details>\n";
        $items = '';
    };
    foreach (content_lines('history.txt') as $line) {
        if (trim($line) === '') { continue; }
        if (preg_match('/^==\s*(.+?)\s*==$/', trim($line), $m)) {
            $flush();
            $title = $m[1];
            continue;
        }
        $items .= '<li>' . linkify(trim($line)) . "</li>\n";
    }
    $flush();
    return $html;
}
