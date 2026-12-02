<?php
// PC name lookup: callsigns whose terminal PC name starts with the given text.
// URL: /findCSfromName.php?pcname=SHACK (POST still works for old forms on other sites).
declare(strict_types=1);
define('DSQ', true);
require __DIR__ . '/inc/bootstrap.php';

const PCNAME_LIMIT = 25;

$raw   = input('pcname');
$q     = strtoupper($raw);
$valid = (bool) preg_match('/^[A-Z0-9_-]{1,64}$/', $q);

page_start($valid ? 'PC name ' . $q : 'PC name lookup', 'pcname');
?>
<form class="lookup" method="get" action="/findCSfromName.php">
  <label for="pcname">PC name (or the start of it)</label>
  <div class="row">
    <input id="pcname" name="pcname" value="<?= h($raw) ?>" maxlength="64" required
           autocapitalize="characters" autocomplete="off" autocorrect="off" spellcheck="false"
           placeholder="e.g. SHACK-PC"<?= $raw === '' ? ' autofocus' : '' ?>>
    <button type="submit">Look up</button>
  </div>
</form>
<?php
if ($raw === '') {
    echo '<p class="intro">Find which callsign registered a terminal with a given PC name. '
       . 'Enter the start of the name to see the first ' . PCNAME_LIMIT . " matches.</p>\n";
} elseif (!$valid) {
    message('error', 'Use only letters A–Z, digits 0–9, hyphens and underscores.');
} else {
    // Escape LIKE wildcards so "_" matches a literal underscore.
    $prefix = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    try {
        $rows = db_rows(
            "SELECT trim(user_cs) AS callsign, pc_hostname
               FROM sync_mng
              WHERE NOT del_flg AND upper(pc_hostname) LIKE \$1 ESCAPE '\\'
              ORDER BY pc_hostname, user_cs
              LIMIT " . PCNAME_LIMIT,
            [$prefix]
        );
    } catch (RuntimeException $e) {
        error_log('dstarquery findCSfromName.php: ' . $e->getMessage());
        message('error', 'The database isn’t answering right now (it may be mid-update). Please try again in a minute.');
        page_end();
        exit;
    }

    header('X-DSQ-Result: ' . ($rows ? 'found' : 'none'));   // for the stats (not sent to browsers)
    if (!$rows) {
        message('empty', 'No PC names start with <strong>' . h($q) . '</strong>.');
    } else {
        $more = count($rows) === PCNAME_LIMIT ? 'First ' . PCNAME_LIMIT . ' shown; type more of the name to narrow it down.' : '';
        ?>
<section class="card">
  <h2>PC names starting with <?= h($q) ?> <span class="count">· <?= count($rows) ?></span></h2>
  <div class="scroll"><table class="data">
    <thead><tr><th>PC name</th><th>Callsign</th></tr></thead>
    <tbody>
<?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= h($r['pc_hostname']) ?></td>
        <td class="cs"><a href="/index.php?callsign=<?= h(rawurlencode($r['callsign'])) ?>"><?= h($r['callsign']) ?></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php if ($more !== ''): ?>
  <p class="hint"><?= h($more) ?></p>
<?php endif; ?>
</section>
<?php
    }
}

page_end();
