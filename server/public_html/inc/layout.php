<?php
// Page frame: head, header, banners, footer, revision history.
declare(strict_types=1);
if (!defined('DSQ')) { http_response_code(404); exit; }

/**
 * Feed status for the header and footer:
 *   when/from/age  the site's data: confirmed current as of when, from which gateway
 *   gateways       each gateway's latest upload: name, seconds ago, and whether it had a problem
 * Read from the feed_status table; falls back to backup.ts if the database can't say.
 */
function feed_status(): array
{
    static $cached = null;           // header and footer both ask; query once per page
    if ($cached === null) {
        $cached = load_feed_status();
    }
    return $cached;
}

function load_feed_status(): array
{
    try {
        $rows = db_rows(
            "SELECT sender, live, extract(epoch FROM confirmed_at)::bigint AS confirmed,
                    extract(epoch FROM last_upload)::bigint AS uploaded, last_result
               FROM feed_status ORDER BY live DESC, sender"
        );
    } catch (RuntimeException $e) {
        $rows = [];
    }
    $out = ['when' => '', 'epoch' => null, 'from' => '', 'sender' => '', 'age' => null, 'gateways' => []];
    foreach ($rows as $r) {
        $ok = !preg_match('/^(rejected|import failed)/', (string) $r['last_result']);
        if ($r['uploaded'] !== null) {
            $out['gateways'][] = ['sender' => $r['sender'], 'name' => strtoupper($r['sender']),
                                  'age' => max(0, time() - (int) $r['uploaded']), 'ok' => $ok];
        }
        if ($r['live'] === 't' && $r['confirmed'] !== null && $out['sender'] === '') {
            $out['sender'] = $r['sender'];
            $out['from']   = strtoupper($r['sender']);
            $out['when']   = date('D M j, g:i A T', (int) $r['confirmed']);   // shown without JavaScript
            $out['epoch']  = (int) $r['confirmed'];                          // site.js shows it in local time
            $out['age']    = max(0, time() - (int) $r['confirmed']);
        }
    }
    if ($out['sender'] !== '') {
        return $out;
    }

    // Fallback: backup.ts looks like "Tue Dec  1 01:30:01 PM CST 2026-kf5bsz"
    $text  = trim((string) @file_get_contents(FEED_TS_FILE));
    $mtime = @filemtime(FEED_TS_FILE);
    if (preg_match('/^(.*\S)\s*-\s*([A-Za-z0-9()]+)$/', $text, $m)) {
        $out['when']   = preg_replace('/\s+/', ' ', $m[1]);
        $out['sender'] = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $m[2]));
        $out['from']   = strtoupper($m[2]);
    } else {
        $out['when'] = $text;
    }
    $out['age'] = $mtime === false ? null : max(0, time() - $mtime);
    return $out;
}

/** [late, stale] thresholds in seconds for a gateway, from how often it normally sends. */
function feed_thresholds(string $sender): array
{
    $minutes = FEED_INTERVALS[$sender] ?? FEED_DEFAULT_INTERVAL;
    return [($minutes + 15) * 60, (3 * $minutes + 15) * 60];
}

function human_age(int $seconds): string
{
    if ($seconds < 90)        { return 'just now'; }
    if ($seconds < 90 * 60)   { return round($seconds / 60) . ' minutes ago'; }
    if ($seconds < 36 * 3600) { return round($seconds / 3600) . ' hours ago'; }
    return round($seconds / 86400) . ' days ago';
}

/** Feed health from the age of the last good restore: [css class, label]. */
function feed_health(?int $age, string $sender): array
{
    [$late, $stale] = feed_thresholds($sender);
    if ($age === null)   { return ['unknown', 'Status unknown']; }
    if ($age <= $late)   { return ['ok', 'Up to date']; }
    if ($age <= $stale)  { return ['late', 'Delayed']; }
    return ['stale', 'Out of date'];
}

/** Asset URL with a version stamp, so browsers pick up changes right away. */
function asset(string $path): string
{
    return $path . '?v=' . (@filemtime(__DIR__ . '/..' . $path) ?: 1);
}

/**
 * A <time> element: the server's text (site time zone) for browsers without JavaScript; site.js
 * rewrites it into each visitor's own time zone using the machine-readable UTC datetime.
 */
function time_tag(?int $epoch, string $text, string $style = ''): string
{
    if ($epoch === null) {
        return '<time>' . h($text) . '</time>';
    }
    return '<time datetime="' . h(gmdate('Y-m-d\TH:i:s\Z', $epoch)) . '" data-local'
         . ($style !== '' ? '="' . h($style) . '"' : '') . '>' . h($text) . '</time>';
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
<meta name="description" content="Look up what the D*STAR network has registered for a ham radio callsign: gateways, terminals, last RF heard, and PC names. Updated from D*STAR gateways every 15 minutes.">
<script src="<?= h(asset('/assets/site.js')) ?>"></script>
<link rel="stylesheet" href="<?= h(asset('/assets/site.css')) ?>">
<link rel="icon" href="/favicon.ico">
</head>
<body>
<header class="site">
  <div class="wrap bar">
    <a class="brand" href="/index.php"><span class="mark" aria-hidden="true">D*</span><span class="name">D<span class="star">*</span>STAR <span class="long">Information </span>Query</span></a>
    <span class="byline">by KE5BMS</span>
    <nav aria-label="Lookups">
<?php foreach ($nav as $key => [$href, $label]): ?>
      <a href="<?= h($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="tools">
      <button type="button" id="display-toggle" class="icon-btn" hidden aria-expanded="false" aria-controls="display-panel" aria-label="Display settings" title="Display settings">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>
      </button>
      <button type="button" id="theme-toggle" class="icon-btn theme-toggle" hidden aria-label="Switch to dark mode" title="Switch to dark mode">
        <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 1.5v2.5M12 20v2.5M1.5 12H4M20 12h2.5M4.6 4.6l1.8 1.8M17.6 17.6l1.8 1.8M4.6 19.4l1.8-1.8M17.6 6.4l1.8-1.8"/></svg>
      </button>
    </div>
  </div>
  <div id="display-panel" class="display-panel" hidden>
    <div class="wrap">
<?php foreach (DISPLAY_SETTINGS as $name => [$legend, $options]): ?>
      <fieldset>
        <legend><?= h($legend) ?></legend>
        <div class="segmented">
<?php foreach ($options as $value => $label): ?>
          <label><input type="radio" name="<?= h($name) ?>" value="<?= h($value) ?>"><span><?= h($label) ?></span></label>
<?php endforeach; ?>
        </div>
      </fieldset>
<?php endforeach; ?>
      <p class="note">Saved in this browser. Status dots also differ in shape: ● up to date, ▲ delayed, ■ out of date.</p>
    </div>
  </div>
</header>
<?php if (date('Y-m-d') < DISPLAY_HINT_UNTIL): ?>
<div id="display-hint" class="display-hint" hidden>
  <p class="wrap"><span><strong>New look!</strong> Prefer a different style, or need easier-to-read colors? Pick a look, light or dark, and color-blind-friendly or high-contrast colors with the settings button
    <svg class="inline-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>
    at the top.</span>
    <span class="actions"><button type="button" id="display-hint-show">Show me</button><button type="button" id="display-hint-close" class="quiet">Dismiss</button></span></p>
</div>
<?php endif; ?>
<?php
    if ($feed['when'] !== '') {
        [$level, $label] = feed_health($feed['age'], $feed['sender']);
        echo '<div class="status"><p class="wrap"><span class="health ' . h($level) . '"><span class="dot" aria-hidden="true"></span>'
           . h($label) . '</span> Database updated ' . time_tag($feed['epoch'], $feed['when'])
           . ($feed['from'] !== '' ? ' from <strong>' . h($feed['from']) . '</strong>' : '')
           . ($feed['age'] !== null ? ' (' . h(human_age($feed['age'])) . ')' : '')
           . "</p></div>\n";
    }
?>
<main class="wrap">
<?php
    $notice = render_notice();
    if ($notice !== '') {
        echo "<aside class=\"banner notice\" role=\"note\">\n$notice</aside>\n";
    }
    if ($feed['age'] !== null && $feed['age'] > feed_thresholds($feed['sender'])[1]) {
        echo '<aside class="banner stale" role="alert"><p><strong>The data may be out of date.</strong> '
           . 'The last update from the gateway arrived ' . h(human_age($feed['age'])) . ".</p></aside>\n";
    }
}

function page_end(): void
{
    $year = date('Y');
    $gateways = feed_status()['gateways'];
    ?>
</main>
<footer class="site">
  <div class="wrap">
<?php if ($gateways): ?>
    <p class="gateways">Gateway feeds
<?php foreach ($gateways as $g): ?>
<?php [$level, $label] = $g['ok'] ? feed_health($g['age'], $g['sender']) : ['stale', 'Last upload had a problem']; ?>
      <span class="gw" title="<?= h($g['name'] . ': ' . $label) ?>"><span class="health <?= h($level) ?>"><span class="dot" role="img" aria-label="<?= h($label) ?>"></span></span><?= h($g['name']) ?> <?= h(human_age($g['age'])) ?></span>
<?php endforeach; ?>
    </p>
<?php endif; ?>
    <p class="links">
      <a href="https://status.ke5bms.com">Status page</a>
      <a href="http://www.dstarusers.org">DstarUsers.org</a>
      <a href="/stats.php">Site stats</a>
      <a href="<?= h(SOURCE_URL) ?>">Source code</a>
    </p>
    <p class="copy">© 2012–<?= h($year) ?> Dave Kleinatland, KE5BMS · Original codebase © 2009–2012 William Stillwell, KI4SWY</p>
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
