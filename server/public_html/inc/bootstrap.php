<?php
// Shared setup for every page. Pages define DSQ and then require this file.
declare(strict_types=1);
if (!defined('DSQ')) { http_response_code(404); exit; }

const SITE_NAME        = 'D*STAR Information Query';
// Where the site's code lives (linked in the footer as "Source code").
const SOURCE_URL       = 'https://github.com/teslar0ssa/dstarquery';
const SITE_URL         = 'https://query.ke5bms.com';
// The website reads the database as role "apache" (php-fpm's OS user) over the local
// socket with peer authentication: no password exists or is stored anywhere.
const DB_DSN           = 'host=/var/run/postgresql dbname=dstar_global user=apache connect_timeout=5';
const FEED_TS_FILE     = __DIR__ . '/../backup.ts';      // fallback status, written after each import
const SITE_TIMEZONE    = 'America/Chicago';
// Feed health. How often each gateway normally sends (minutes); others are assumed every 30.
// From the newest export that confirms the site's data is current:
//   green  "Up to date"   within one interval + 15 minutes           (nothing missed)
//   yellow "Delayed"      within three intervals + 15 minutes        (one or two sends missed)
//   red    "Out of date"  beyond that, plus a warning banner         (three or more missed)
const FEED_INTERVALS   = ['wd5tr' => 15, 'kf5bsz' => 60];
const FEED_DEFAULT_INTERVAL = 30;
const CONTENT_DIR      = __DIR__ . '/../content';          // notice.txt, history.txt (edit on GitHub)
const CALLOOK_TIMEOUT  = 3;                                // seconds

// "New look" banner pointing at the display settings button: shown (with JavaScript) until the visitor
// dismisses it or opens the settings, and not at all after this date.
const DISPLAY_HINT_UNTIL = '2027-03-01';

// Display settings offered in the header (site.js saves the visitor's choices in their browser).
const DISPLAY_SETTINGS = [
    'look'    => ['Look', ['clean' => 'Clean', 'console' => 'Console']],
    'theme'   => ['Brightness', ['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Match device']],
    'palette' => ['Colors', ['standard' => 'Standard', 'cvd' => 'Color-blind friendly', 'contrast' => 'High contrast']],
];

require __DIR__ . '/db.php';
require __DIR__ . '/text.php';
require __DIR__ . '/callook.php';
require __DIR__ . '/layout.php';

date_default_timezone_set(SITE_TIMEZONE);
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; "
     . "form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

/** Escape text for HTML. */
// Buffer the page so a response header (X-DSQ-Result, for the stats) can be set after output starts.
ob_start();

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
