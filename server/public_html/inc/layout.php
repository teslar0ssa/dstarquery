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

function page_start(string $title, string $active): void
{
    $css   = '/assets/site.css?v=' . (@filemtime(__DIR__ . '/../assets/site.css') ?: 1);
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
<link rel="stylesheet" href="<?= h($css) ?>">
<link rel="icon" href="/favicon.ico">
</head>
<body>
<header class="site">
  <div class="wrap">
    <a class="brand" href="/index.php"><?= h(SITE_NAME) ?></a>
    <span class="byline">KI4SWY / KE5BMS</span>
    <nav>
<?php foreach ($nav as $key => [$href, $label]): ?>
      <a href="<?= h($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
    </nav>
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
        echo '<p class="feed">Database updated <time>' . h($feed['when']) . '</time>'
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
