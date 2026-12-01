<?php
// Callsign lookup: licence info (callook.info), registered repeaters, and terminals.
// URL: /index.php?callsign=KE5BMS (POST still works for old forms on other sites).
declare(strict_types=1);
define('DSQ', true);
require __DIR__ . '/inc/bootstrap.php';

$raw   = input('callsign');
$call  = strtoupper($raw);
$valid = (bool) preg_match('/^[A-Z0-9]{1,8}$/', $call);

page_start($valid ? $call : '', 'callsign');
?>
<form class="lookup" method="get" action="/index.php">
  <label for="callsign">Callsign</label>
  <div class="row">
    <input id="callsign" name="callsign" value="<?= h($raw) ?>" maxlength="12" required
           autocapitalize="characters" autocomplete="off" autocorrect="off" spellcheck="false"
           placeholder="e.g. KE5BMS"<?= $raw === '' ? ' autofocus' : '' ?>>
    <button type="submit">Look up</button>
  </div>
</form>
<?php
if ($raw === '') {
    ?>
<section class="intro">
  <p>See what the D*STAR network has registered for a callsign: which gateways hold its registration,
     each terminal (callsign + module), where it was last heard on RF, and its PC name.</p>
  <details>
    <summary>What does this site do?</summary>
    <p>This site is useful for D*STAR users and administrators alike. Users can enter their callsign to see
       what the D*STAR network shows registered to them: all registered terminals, at which gateways, and
       where the last transmission took place for each terminal. Administrators can use it to diagnose
       problems with terminal registration, or to make sure a new registration request on their gateway is
       not a duplicate. The database is replicated from a D*STAR gateway twice an hour.</p>
    <p>Have a PC name and need the callsign? Use the <a href="/findCSfromName.php">PC name lookup</a>.</p>
  </details>
</section>
<?php
} elseif (!$valid) {
    message('error', 'That doesn’t look like a callsign. Use only letters A–Z and digits 0–9, up to 8 characters.');
} else {
    echo '<h2 class="result-title">' . h($call) . "</h2>\n";

    if ($info = callook_lookup($call)) {
        echo render_callook($info);
    }

    try {
        $repeaters = db_rows(
            'SELECT trim(r.regist_rp_cs) AS repeater,
                    (SELECT count(*) FROM sync_mng m
                      WHERE NOT m.del_flg AND m.user_cs = r.user_cs
                        AND m.regist_rp_cs = r.regist_rp_cs) AS terminals
               FROM sync_rip r
              WHERE NOT r.del_flg AND r.user_cs = $1
              ORDER BY terminals DESC, repeater',
            [$call]
        );
        $terminals = db_rows(
            "SELECT trim(target_cs) AS terminal, trim(zonerp_cs) AS last_rx, pc_hostname,
                    to_char(last_mod_time, 'YYYY-MM-DD HH24:MI') AS updated
               FROM sync_mng
              WHERE NOT del_flg AND user_cs = $1
              ORDER BY target_cs",
            [$call]
        );
    } catch (RuntimeException $e) {
        error_log('dstarquery index.php: ' . $e->getMessage());
        message('error', 'The database isn’t answering right now (it may be mid-update). Please try again in a minute.');
        page_end();
        exit;
    }

    if (!$repeaters && !$terminals) {
        message('empty', 'No D*STAR registration found for <strong>' . h($call) . '</strong>.');
    }

    if ($repeaters) {
        ?>
<section class="card">
  <h3>Registered at</h3>
  <div class="scroll"><table>
    <thead><tr><th>Gateway</th><th class="num">Terminals</th><th>More</th></tr></thead>
    <tbody>
<?php foreach ($repeaters as $r): ?>
      <tr>
        <td class="cs"><?= h($r['repeater']) ?><?= (int) $r['terminals'] > 0 ? ' <span class="home" title="Possible home gateway">★</span>' : '' ?></td>
        <td class="num"><?= (int) $r['terminals'] ?></td>
        <td><a href="http://www.dstarusers.org/viewrepeater.php?system=<?= h(rawurlencode(strtoupper($r['repeater']))) ?>">DstarUsers</a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint">★ Possible home gateway: where you would edit the terminal information below.</p>
</section>
<?php
    }

    if ($terminals) {
        ?>
<section class="card">
  <h3>Terminals</h3>
  <div class="scroll"><table class="stack">
    <thead><tr><th>Terminal</th><th>Last RF RX</th><th>PC name</th><th>Updated (UTC)</th></tr></thead>
    <tbody>
<?php foreach ($terminals as $t): ?>
      <tr>
        <td class="cs" data-label="Terminal"><?= h($t['terminal']) ?></td>
        <td class="cs" data-label="Last RF RX"><?= h($t['last_rx']) ?></td>
        <td data-label="PC name"><?= h($t['pc_hostname']) ?></td>
        <td class="nowrap" data-label="Updated (UTC)"><?= h($t['updated']) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php
    }
}

page_end();
