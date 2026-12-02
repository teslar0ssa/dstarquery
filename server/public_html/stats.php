<?php
// Site stats: how the site is used, counted hourly from the web server's logs by dstarquery-stats.
// No cookies or tracking scripts; no IP addresses or searched callsigns are kept.
declare(strict_types=1);
define('DSQ', true);
require __DIR__ . '/inc/bootstrap.php';

page_start('Site stats', 'stats');

/** Whole number with thousands separators. */
function n(mixed $v): string
{
    return number_format((float) ($v ?? 0));
}

/** Percent of $part in $whole, or a dash. */
function pct(mixed $part, mixed $whole): string
{
    return (float) $whole > 0 ? round(100 * (float) $part / (float) $whole) . '%' : '–';
}

/**
 * A small bar chart as inline SVG (no scripts or styles needed).
 * $bars: list of [label, value]; every bar gets a tooltip with its label and value.
 */
function bar_chart(array $bars, string $summary, int $height = 140): string
{
    $count = max(1, count($bars));
    $max   = max(1, max(array_map(fn ($b) => (int) $b[1], $bars ?: [['', 0]])));
    $w     = 10;                      // one bar slot in viewBox units; bars are 80% of it
    $svg   = '<svg class="chart" viewBox="0 0 ' . ($count * $w) . ' ' . $height . '" preserveAspectRatio="none"'
           . ' role="img" aria-label="' . h($summary) . '">';
    foreach (array_values($bars) as $i => [$label, $value]) {
        $bh   = (int) $value > 0 ? max(1.5, round((int) $value / $max * ($height - 2), 1)) : 0;
        $svg .= '<rect class="bar" x="' . ($i * $w + 1) . '" y="' . ($height - $bh) . '" width="' . ($w - 2) . '" height="' . $bh . '">'
              . '<title>' . h($label . ': ' . n($value)) . '</title></rect>';
    }
    return $svg . '</svg>';
}

try {
    $today = date('Y-m-d');
    $since = db_rows('SELECT min(day)::text AS first, extract(epoch FROM max(updated_at))::bigint AS updated
                        FROM site_stats_daily');
    $first   = $since[0]['first'] ?? null;
    $updated = isset($since[0]['updated']) ? (int) $since[0]['updated'] : null;
} catch (RuntimeException $e) {
    $first = null;                     // table not created yet (the counter hasn't run)
}

if ($first === null) {
    echo '<p class="msg">No stats yet. They are counted every hour from the web server’s logs; check back soon.</p>';
    page_end();
    exit;
}

$p30 = [date('Y-m-d', strtotime('-29 days')), $today];
$sum = db_rows(
    'SELECT sum(page_views) AS views, sum(visitors) AS visitors, round(avg(visitors)) AS avg_visitors,
            sum(callsign_searches) AS callsign, sum(pcname_searches) AS pcname,
            sum(searches_found) AS found, sum(searches_none) AS none, sum(mobile_views) AS mobile,
            count(*) AS days
       FROM site_stats_daily WHERE day BETWEEN $1 AND $2',
    $p30
)[0];
$all = db_rows(
    'SELECT sum(page_views) AS views, round(avg(visitors)) AS avg_visitors,
            sum(callsign_searches) AS callsign, sum(pcname_searches) AS pcname, count(*) AS days
       FROM site_stats_daily'
)[0];
// First day in the 30-day window with found/not-found results (that counting began 2026-12-01).
$foundSince = db_rows('SELECT min(day)::text AS d FROM site_stats_daily
                        WHERE searches_found + searches_none > 0 AND day BETWEEN $1 AND $2', $p30)[0]['d'] ?? $today;
$todayRow = db_rows('SELECT page_views, visitors, callsign_searches + pcname_searches AS searches
                       FROM site_stats_daily WHERE day = $1', [$today])[0] ?? null;

// Daily series for the last 60 days (days without a row count as zero)
$series = [];
foreach (db_rows("SELECT day::text AS day, visitors, callsign_searches + pcname_searches AS searches
                    FROM site_stats_daily WHERE day > $1::date - 60 ORDER BY day", [$today]) as $r) {
    $series[$r['day']] = $r;
}
$searchBars = $visitorBars = [];
for ($i = 59; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    if ($d < $first) {
        continue;
    }
    $label = date('D M j', strtotime($d));
    $searchBars[]  = [$label, (int) ($series[$d]['searches'] ?? 0)];
    $visitorBars[] = [$label, (int) ($series[$d]['visitors'] ?? 0)];
}

$hours = db_rows(
    'SELECT h - 1 AS hour, sum(v) AS views
       FROM site_stats_daily, unnest(views_by_hour) WITH ORDINALITY AS u(v, h)
      WHERE day BETWEEN $1 AND $2 GROUP BY h ORDER BY h',
    $p30
);
$hourBars = array_map(fn ($r) => [date('g A', mktime((int) $r['hour'], 0)), (int) $r['views']], $hours);
$busiest  = $hourBars ? array_reduce($hourBars, fn ($c, $b) => $c === null || $b[1] > $c[1] ? $b : $c) : null;

$months = db_rows(
    "SELECT to_char(date_trunc('month', day), 'Mon YYYY') AS month, count(*) AS days,
            sum(visitors) AS visitors, sum(page_views) AS views,
            sum(callsign_searches) AS callsign, sum(pcname_searches) AS pcname,
            sum(searches_found) AS found, sum(searches_found + searches_none) AS judged
       FROM site_stats_daily GROUP BY date_trunc('month', day) ORDER BY date_trunc('month', day) DESC LIMIT 24"
);
$years = db_rows(
    "SELECT extract(year FROM day)::int AS year, count(*) AS days, min(day)::text AS first,
            sum(visitors) AS visitors, sum(page_views) AS views,
            sum(callsign_searches) AS callsign, sum(pcname_searches) AS pcname
       FROM site_stats_daily GROUP BY 1 ORDER BY 1 DESC"
);
$refs = db_rows(
    'SELECT domain, sum(visits) AS visits FROM site_stats_referrers
      WHERE day BETWEEN $1 AND $2 GROUP BY domain ORDER BY visits DESC, domain LIMIT 10',
    $p30
);

$searches = (int) $sum['callsign'] + (int) $sum['pcname'];
$judged   = (int) $sum['found'] + (int) $sum['none'];
?>
<section class="stats-intro">
  <h1>Site stats</h1>
  <p class="intro">How the site is used, counted from the web server’s logs since <?= h(date('F j, Y', strtotime($first))) ?>.
     No cookies or tracking, and no IP addresses or searched callsigns are kept. Automated traffic (search engines, monitors) is left out.</p>
<?php if ($updated !== null): ?>
  <p class="updated">Updated every hour. Last update: <?= time_tag($updated, date('D M j, g:i A T', $updated)) ?><?=
      time() - $updated > 9000 ? ' <strong class="late-note">Late: the hourly count hasn’t run since.</strong>' : '' ?></p>
<?php endif; ?>
</section>

<h2 class="period">Last 30 days</h2>
<section class="tiles" aria-label="Last 30 days">
  <div class="tile"><span class="value"><?= n($sum['avg_visitors']) ?></span><span class="label">visitors a day<br><small>on average</small></span></div>
  <div class="tile"><span class="value"><?= n($searches) ?></span><span class="label">searches<br><small><?= n($sum['callsign']) ?> callsign · <?= n($sum['pcname']) ?> PC name</small></span></div>
  <div class="tile"><span class="value"><?= $judged ? pct($sum['found'], $judged) : '–' ?></span><span class="label">of searches found a registration<br><small><?= !$judged ? 'not counted yet'
        : 'of ' . n($judged) . ' checked' . ($foundSince > $p30[0] ? ' since ' . h(date('M j, Y', strtotime($foundSince))) : '') ?></small></span></div>
  <div class="tile"><span class="value"><?= pct($sum['mobile'], $sum['views']) ?></span><span class="label">of page views on phones and tablets<br><small><?= n($sum['views']) ?> page views</small></span></div>
</section>
<?php if ($todayRow): ?>
<p class="hint today">Today so far: <?= n($todayRow['visitors']) ?> visitors, <?= n($todayRow['searches']) ?> searches, <?= n($todayRow['page_views']) ?> page views.</p>
<?php endif; ?>

<h2 class="period">All time <span class="count">· since <?= h(date('F j, Y', strtotime($first))) ?> (<?= n($all['days']) ?> days)</span></h2>
<section class="tiles" aria-label="All time">
  <div class="tile"><span class="value"><?= n((int) $all['callsign'] + (int) $all['pcname']) ?></span><span class="label">searches<br><small><?= n($all['callsign']) ?> callsign · <?= n($all['pcname']) ?> PC name</small></span></div>
  <div class="tile"><span class="value"><?= n($all['views']) ?></span><span class="label">page views</span></div>
  <div class="tile"><span class="value"><?= n($all['avg_visitors']) ?></span><span class="label">visitors a day<br><small>on average</small></span></div>
</section>

<section class="card">
  <h2>Searches per day</h2>
  <div class="chart-box">
    <?= bar_chart($searchBars, 'Searches per day for the last ' . count($searchBars) . ' days') ?>
    <p class="axis"><span><?= h($searchBars[0][0] ?? '') ?></span><span>max <?= n(max(array_column($searchBars, 1) ?: [0])) ?> a day</span><span><?= h(end($searchBars)[0] ?? '') ?></span></p>
  </div>
</section>

<section class="card">
  <h2>Visitors per day</h2>
  <div class="chart-box">
    <?= bar_chart($visitorBars, 'Visitors per day for the last ' . count($visitorBars) . ' days') ?>
    <p class="axis"><span><?= h($visitorBars[0][0] ?? '') ?></span><span>max <?= n(max(array_column($visitorBars, 1) ?: [0])) ?> a day</span><span><?= h(end($visitorBars)[0] ?? '') ?></span></p>
  </div>
</section>

<?php if ($hourBars): ?>
<section class="card">
  <h2>Busiest times <span class="count">· page views by hour, Central time, last 30 days</span></h2>
  <div class="chart-box">
    <?= bar_chart($hourBars, 'Page views by hour of day; busiest ' . ($busiest[0] ?? ''), 100) ?>
    <p class="axis"><span>12 AM</span><span>busiest: <?= h($busiest[0] ?? '–') ?></span><span>11 PM</span></p>
  </div>
</section>
<?php endif; ?>

<?php if (count($years) > 1): ?>
<section class="card">
  <h2>By year</h2>
  <div class="scroll"><table class="stack">
    <thead><tr><th>Year</th><th class="num">Visitors a day</th><th class="num">Callsign searches</th><th class="num">PC name searches</th><th class="num">Page views</th></tr></thead>
    <tbody>
<?php foreach ($years as $y): ?>
      <tr>
        <td data-label="Year"><?= (int) $y['year'] ?><?= (int) $y['year'] === (int) date('Y') ? ' <span class="count">(so far)</span>' : '' ?><?= (int) $y['year'] !== (int) date('Y') && (int) $y['days'] < 365 ? ' <span class="count">(' . n($y['days']) . ' days' . ($y['first'] > $y['year'] . '-01-01' ? ', from ' . h(date('M j', strtotime($y['first']))) : '') . ')</span>' : '' ?></td>
        <td class="num" data-label="Visitors a day"><?= n(round((int) $y['visitors'] / max(1, (int) $y['days']))) ?></td>
        <td class="num" data-label="Callsign searches"><?= n($y['callsign']) ?></td>
        <td class="num" data-label="PC name searches"><?= n($y['pcname']) ?></td>
        <td class="num" data-label="Page views"><?= n($y['views']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

<section class="card">
  <h2>By month <span class="count">· last 24</span></h2>
  <div class="scroll"><table class="stack">
    <thead><tr><th>Month</th><th class="num">Visitors a day</th><th class="num">Callsign searches</th><th class="num">PC name searches</th><th class="num">Found</th><th class="num">Page views</th></tr></thead>
    <tbody>
<?php foreach ($months as $m): ?>
      <tr>
        <td data-label="Month"><?= h($m['month']) ?><?= (int) $m['days'] < 28 ? ' <span class="count">(' . (int) $m['days'] . ((int) $m['days'] === 1 ? ' day' : ' days') . ')</span>' : '' ?></td>
        <td class="num" data-label="Visitors a day"><?= n(round((int) $m['visitors'] / max(1, (int) $m['days']))) ?></td>
        <td class="num" data-label="Callsign searches"><?= n($m['callsign']) ?></td>
        <td class="num" data-label="PC name searches"><?= n($m['pcname']) ?></td>
        <td class="num" data-label="Found"><?= (int) $m['judged'] ? pct($m['found'], $m['judged']) : '–' ?></td>
        <td class="num" data-label="Page views"><?= n($m['views']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<?php if ($refs): ?>
<section class="card">
  <h2>Where visitors come from <span class="count">· links followed to this site, last 30 days</span></h2>
  <div class="scroll"><table>
    <tbody>
<?php foreach ($refs as $r): ?>
      <tr><td class="mono"><?= h($r['domain']) ?></td><td class="num"><?= n($r['visits']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint">Visits that came straight from a bookmark or typed address aren’t listed.</p>
</section>
<?php endif;

page_end();
