<?php
// Page frame: head, header, banners, footer, revision history.
declare(strict_types=1);
if (!defined('DSQ')) { http_response_code(404); exit; }

/** Last feed update: text from backup.ts plus its age in seconds (null if unknown). */
function feed_status(): array
{
    $text  = trim((string) @file_get_contents(FEED_TS_FILE));
    $mtime = @filemtime(FEED_TS_FILE);
    $when  = $text;
    $from  = '';
    // backup.ts looks like "Tue Dec  1 01:30:01 PM CST 2026-kf5bsz"
    if (preg_match('/^(.*\S)\s*-\s*([A-Za-z0-9()]+)$/', $text, $m)) {
        $when = $m[1];
        $from = strtoupper($m[2]);
    }
    return [
        'when' => preg_replace('/\s+/', ' ', $when),
        'from' => $from,
        'age'  => $mtime === false ? null : max(0, time() - $mtime),
    ];
}

function human_age(int $seconds): string
{
    if ($seconds < 90)        { return 'just now'; }
    if ($seconds < 90 * 60)   { return round($seconds / 60) . ' minutes ago'; }
    if ($seconds < 36 * 3600) { return round($seconds / 3600) . ' hours ago'; }
    return round($seconds / 86400) . ' days ago';
}

/** Feed health from the age of the last good restore: [css class, label]. */
function feed_health(?int $age): array
{
    if ($age === null)            { return ['unknown', 'Status unknown']; }
    if ($age <= FEED_LATE_AFTER)  { return ['ok', 'Up to date']; }
    if ($age <= FEED_STALE_AFTER) { return ['late', 'Delayed']; }
    return ['stale', 'Out of date'];
}

/** Asset URL with a version stamp, so browsers pick up changes right away. */
function asset(string $path): string
{
    return $path . '?v=' . (@filemtime(__DIR__ . '/..' . $path) ?: 1);
}

function page_start(string $title, string $active): void
{
    $feed  = feed_status();
    $nav   = [
        'callsign' => ['/index.php', 'Callsign lookup'],
        'pcname'   => ['/findCSfromName.php', 'PC name lookup'],
    ];
    $full = $title === '' ? SITE_NAME : $title . ' · ' . SITE_NAME;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= h($full) ?></title>
<meta name="description" content="Look up what the D*STAR network has registered for a ham radio callsign: gateways, terminals, last RF heard, and PC names. Updated from a D*STAR gateway every 30 minutes.">
<script src="<?= h(asset('/assets/theme.js')) ?>"></script>
<link rel="stylesheet" href="<?= h(asset('/assets/site.css')) ?>">
<link rel="icon" href="/favicon.ico">
</head>
<body>
<header class="site">
  <div class="wrap">
    <div class="title">
      <a class="brand" href="/index.php"><?= h(SITE_NAME) ?></a>
      <span class="byline">by KE5BMS</span>
    </div>
    <nav>
<?php foreach ($nav as $key => [$href, $label]): ?>
      <a href="<?= h($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
    </nav>
    <button type="button" id="theme-toggle" class="theme-toggle" hidden aria-label="Switch to dark mode" title="Switch to dark mode">
      <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
      <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 1.5v2.5M12 20v2.5M1.5 12H4M20 12h2.5M4.6 4.6l1.8 1.8M17.6 17.6l1.8 1.8M4.6 19.4l1.8-1.8M17.6 6.4l1.8-1.8"/></svg>
    </button>
  </div>
</header>
<main class="wrap">
<?php
    $notice = render_notice();
    if ($notice !== '') {
        echo "<aside class=\"banner notice\" role=\"note\">\n$notice</aside>\n";
    }
    if ($feed['age'] !== null && $feed['age'] > FEED_STALE_AFTER) {
        echo '<aside class="banner stale" role="alert"><p><strong>The data may be out of date.</strong> '
           . 'The last update from the gateway arrived ' . h(human_age($feed['age'])) . ".</p></aside>\n";
    }
    if ($feed['when'] !== '') {
        [$level, $label] = feed_health($feed['age']);
        echo '<p class="feed"><span class="health ' . h($level) . '"><span class="dot" aria-hidden="true"></span>'
           . h($label) . '</span> Database updated <time>' . h($feed['when']) . '</time>'
           . ($feed['from'] !== '' ? ' from ' . h($feed['from']) : '')
           . ($feed['age'] !== null ? ' (' . h(human_age($feed['age'])) . ')' : '')
           . "</p>\n";
    }
}

function page_end(): void
{
    $year = date('Y');
    ?>
</main>
<footer class="site">
  <div class="wrap">
    <p class="links">
      <a href="https://status.ke5bms.com">Status page</a>
      <a href="http://www.dstarusers.org">DstarUsers.org</a>
    </p>
    <p class="copy">© 2012–<?= h($year) ?> Dave Kleinatland, KE5BMS<br>
       Original codebase © 2009–2012 William Stillwell, KI4SWY</p>
    <details class="revisions">
      <summary>Revision history</summary>
<?= render_history() ?>
    </details>
  </div>
</footer>
</body>
</html>
<?php
}

/** A message box for errors or empty results. */
function message(string $kind, string $html): void
{
    echo '<p class="msg ' . h($kind) . '">' . $html . "</p>\n";
}
