<?php
// Shared setup for every page. Pages define DSQ and then require this file.
declare(strict_types=1);
if (!defined('DSQ')) { http_response_code(404); exit; }

const SITE_NAME        = 'D*STAR Information Query';
const SITE_URL         = 'https://query.ke5bms.com';
// The website reads the database as role "apache" (php-fpm's OS user) over the local
// socket with peer authentication: no password exists or is stored anywhere.
const DB_DSN           = 'host=/var/run/postgresql dbname=dstar_global user=apache connect_timeout=5';
const FEED_TS_FILE     = __DIR__ . '/../backup.ts';      // written by dbrestore after each good restore
const FEED_STALE_AFTER = 2 * 3600;                         // seconds before the "may be out of date" banner
const CONTENT_DIR      = __DIR__ . '/../content';          // notice.txt, history.txt (edit on GitHub)
const CALLOOK_TIMEOUT  = 3;                                // seconds

require __DIR__ . '/db.php';
require __DIR__ . '/text.php';
require __DIR__ . '/callook.php';
require __DIR__ . '/layout.php';

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; "
     . "form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

/** Escape text for HTML. */
function h(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** A form/query value as a trimmed string ('' when missing). GET or POST, so old forms keep working. */
function input(string $name): string
{
    $v = $_GET[$name] ?? $_POST[$name] ?? '';
    return is_string($v) ? trim($v) : '';
}
