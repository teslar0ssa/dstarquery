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
       not a duplicate. The database is copied from D*STAR gateways every 15 minutes.</p>
    <p>Have a PC name and need the callsign? Use the <a href="/findCSfromName.php">PC name lookup</a>.</p>
  </details>
</section>
<?php
} elseif (!$valid) {
    message('error', 'That doesn’t look like a callsign. Use only letters A–Z and digits 0–9, up to 8 characters.');
} else {
    $info = callook_lookup($call);
    $lic  = $info ? callook_facts($info) : null;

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
                    to_char(last_mod_time, 'YYYY-MM-DD HH24:MI') AS updated,
                    extract(epoch FROM last_mod_time)::bigint AS updated_epoch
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

    header('X-DSQ-Result: ' . ($repeaters || $terminals ? 'found' : 'none'));   // for the stats (not sent to browsers)

    // One-line summary under the callsign, e.g. "3 terminals · 2 gateways · home WD5TR B"
    $summary = [];
    if ($repeaters) {
        $n = count($terminals);
        $g = count($repeaters);
        $summary[] = $n . ($n === 1 ? ' terminal' : ' terminals');
        $summary[] = $g . ($g === 1 ? ' gateway' : ' gateways');
        if ((int) $repeaters[0]['terminals'] > 0) {
            $summary[] = 'home ' . $repeaters[0]['repeater'];
        }
    }
    ?>
<?php
    // Registration check: a callsign should be registered at exactly one gateway.
    $gw = fn ($cs) => preg_replace('/\s+/', ' ', trim($cs));
    if (count($repeaters) > 1) {
        $central = in_array('REGIST', array_map(fn ($r) => $gw($r['repeater']), $repeaters), true);
        $names = array_map(fn ($r) => '<strong>' . h($gw($r['repeater'])) . '</strong>', $repeaters);
        $list  = implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names);
        $homes = array_values(array_filter($repeaters, fn ($r) => (int) $r['terminals'] > 0));
        $keep  = count($homes) === 1
            ? 'Keep the registration at <strong>' . h($gw($homes[0]['repeater'])) . '</strong>, where the terminals are (★ Home),
               and ask the administrators of the other ' . (count($repeaters) > 2 ? 'gateways' : 'gateway') . ' to delete theirs.'
            : 'Keep the registration at the gateway you actually use (normally your local repeater\'s) and ask the
               administrators of the others to delete theirs.';
        ?>
<section class="callout bad" aria-labelledby="reg-check">
  <svg class="callout-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4.5M12 17.5v.01"/></svg>
  <div>
    <h2 id="reg-check">Registered on <?= count($repeaters) ?> gateways</h2>
    <p><strong><?= h($call) ?></strong> is registered on <?= $list ?>. A callsign should be registered on only one
       D*STAR gateway: duplicate registrations cause problems in the D*STAR registration database and can keep
       calls routed to <?= h($call) ?> from reaching it.</p>
    <p><?= $keep ?> Only the gateway where a registration was made can change or remove it.<?= $central
        ? ' <strong>REGIST</strong> is the central registration gateway, <a href="https://regist.dstargateway.org/">regist.dstargateway.org</a>; its administrators handle that one.'
        : '' ?></p>
  </div>
</section>
<?php
    } elseif (!$repeaters && !$terminals) {
        ?>
<section class="callout ok" aria-labelledby="reg-check">
  <svg class="callout-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="m7.5 12.5 3 3 6-6.5"/></svg>
  <div>
    <h2 id="reg-check">Not registered on any gateway</h2>
    <p><strong><?= h($call) ?></strong> has no D*STAR registration, so it appears clear to register. Register at
       one gateway only, preferably your local repeater's: its registration page is listed on
       <a href="http://www.dstarusers.org/repeaters.php">DStarUsers.org</a>. No D*STAR repeater near you? You can
       register at REGIST, the central registration gateway, at
       <a href="https://regist.dstargateway.org/">regist.dstargateway.org</a>.</p>
    <p>Already applied somewhere? Wait for that gateway to approve it rather than applying again. Approval can
       take a few days, and new registrations appear here shortly after.</p>
  </div>
</section>
<?php
    }
    ?>
<div class="result">
  <div class="id">
    <section class="hero" aria-label="Callsign">
<?php if ($lic): ?>
      <p class="kicker"><?= h(implode(' · ', array_filter([$lic['kind'], $lic['class']]))) ?></p>
<?php endif; ?>
      <h1><?= h($call) ?></h1>
<?php if ($summary): ?>
      <p class="summary"><?= h(implode(' · ', $summary)) ?></p>
<?php endif; ?>
    </section>
<?php if ($lic): ?>
    <dl class="facts">
<?php foreach ($lic['facts'] as $label => $value): ?>
      <dt><?= h($label) ?></dt><dd><?= h($value) ?></dd>
<?php endforeach; ?>
      <dt>Source</dt><dd><a href="https://callook.info/<?= h(rawurlencode($call)) ?>">callook.info</a><?php if ($lic['uls']): ?> · <a href="<?= h($lic['uls']) ?>">FCC licence record</a><?php endif; ?></dd>
    </dl>
<?php endif; ?>
  </div>
<?php
    if ($repeaters) {
        ?>
  <section class="card">
    <h2>Registered at</h2>
    <div class="scroll"><table>
      <thead><tr><th>Gateway</th><th class="num">Terminals</th><th class="num"><span class="visually-hidden">Link</span></th></tr></thead>
      <tbody>
<?php foreach ($repeaters as $r): ?>
        <tr>
          <td class="cs"><?= h($r['repeater']) ?><?= (int) $r['terminals'] > 0 ? '<span class="badge" title="Possible home gateway">★ Home</span>' : '' ?><?= $gw($r['repeater']) === 'REGIST' ? '<span class="gw-note">central registration gateway</span>' : '' ?></td>
          <td class="num"><?= (int) $r['terminals'] ?></td>
<?php if ($gw($r['repeater']) === 'REGIST'): ?>
          <td class="num link"><a href="https://regist.dstargateway.org/" title="The central registration gateway"><span class="link-text">regist.dstargateway.org </span>↗</a></td>
<?php else: ?>
          <td class="num link"><a href="http://www.dstarusers.org/viewrepeater.php?system=<?= h(rawurlencode(strtoupper(trim($r['repeater'])))) ?>" title="<?= h(trim($r['repeater'])) ?> on DstarUsers"><span class="link-text">DstarUsers </span>↗</a></td>
<?php endif; ?>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="hint">★ Home: the possible home gateway, where you would edit the terminals below.</p>
  </section>
<?php
    }

    if ($terminals) {
        ?>
  <section class="card">
    <h2>Terminals <span class="count">· <?= count($terminals) ?></span></h2>
    <div class="scroll"><table class="stack data">
      <thead><tr><th>Terminal</th><th>Last heard on RF</th><th>PC name</th><th class="num">Updated</th></tr></thead>
      <tbody>
<?php foreach ($terminals as $t): ?>
        <tr>
          <td class="cs" data-label="Terminal"><?= h($t['terminal']) ?></td>
          <td data-label="Last heard on RF"><?= h($t['last_rx']) ?></td>
          <td class="mono" data-label="PC name"><?= h($t['pc_hostname']) ?></td>
          <td class="num nowrap" data-label="Updated"><?= time_tag($t['updated_epoch'] === null ? null : (int) $t['updated_epoch'], $t['updated'] . ' UTC', 'short') ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
<?php
    }
    echo "</div>\n";
}

page_end();
