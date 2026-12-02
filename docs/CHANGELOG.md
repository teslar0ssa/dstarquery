# Changelog

How this project got here, one entry per pull request in the original (private) repository, newest first.
The pull request numbers refer to that repository; the matching merge commits are in this history
("Merge pull request #N ..."). When the history was published, the home hostname that #4 briefly
included (and #5 removed) was replaced with `home.example.net` throughout.

## #13 · Deploy tool: re-run apply with the new version after updating itself
*Merged 2026-12-02*

`--apply-system` runs the deploy tool that's already installed on the server. So when a release added a new system file, like `dstarquery-stats` in #12, the first run only updated the tool's own list, and a second run was needed to install the new file.

Now, when the tool updates itself, it immediately runs `--apply-system` again with the new version. It still asks before changing anything.

**Tested** in the sandbox: an older tool that didn't know about the new file installed the updated tool, and the second pass then found and installed the new file.

---

## #12 · Site stats: usage counts from the logs and a public stats page
*Merged 2026-12-02*

Adds a public **Site stats** page, linked from the footer, built from the web server's own logs. It uses no cookies, no tracking scripts and no third-party services.

**What's counted per day** (Central time):
- **Visitors:** distinct address + browser pairs, counted in memory with a throwaway key. Only the number is kept, never an IP address.
- **Page views:** total, by hour of day, and the share on phones and tablets.
- **Searches:** callsign and PC name lookups, and how many found a registration. nginx logs this from a new `X-DSQ-Result` header that browsers never see.
- **Referring sites:** for example dstarusers.org or Google.
- **Automated requests and server errors:** counted separately and left out of the visitor numbers.

Searched callsigns are never stored.

**Page:** shows 30-day figures, searches and visitors per day for 60 days, the busiest hours, a monthly table (kept indefinitely; a row is tiny) and the top referring sites. The charts are inline SVG, so the security policy is unchanged.

**Server:**
- **Collector:** `dstarquery-stats` runs hourly from root's cron.
- **First run:** run it with `--all` to backfill from the logs still on disk, about 10 days.
- **Config changes:** the nginx log format gains one field and `X-DSQ-Result` is hidden from browsers.
- **Applying it:** these are system files, so it needs `--apply-system`.

**Tested** in the sandbox:
- 12 days of generated, rotated and compressed logs, including bots, errors, phones, and lines from before and after the log-format change.
- Backfilling, and hourly reruns that rewrite only complete days.
- The real nginx config, which logs found/none and hides the header.
- The page in both looks, light and dark, and at phone width.
- WCAG AA contrast in all 12 display combinations.

---

## #11 · Default to Clean + Light; banner wording
*Merged 2026-12-02*

- **New defaults:** new visitors now get the Clean look in Light, and so do browsers with JavaScript off. Choices visitors have already saved, such as Console or Dark, keep working.
- **"Match device":** still offered, and now saved as a choice of its own.
- **Settings order:** the panel lists the defaults first (Clean, Light).
- **Banner wording:** "Prefer the old style," is now "Prefer a different style,".

**Tested** in headless Chrome:
- First visits on light and dark devices both start in Clean + Light.
- "Match device", the sun/moon button and earlier saved choices all work.
- JavaScript turned off.
- All 12 combinations of look, brightness and colors still meet WCAG AA contrast.

---

## #10 · New look: Console and Clean styles, display settings, accessible palettes
*Merged 2026-12-01*

This is the redesign from the design pass. "Console" (direction B) is the default look and "Clean" (direction A) the alternative. Visitors choose in a new display settings panel.

**Display settings** (the sliders button in the header). Choices are saved in the browser:
- **Look:** Console or Clean.
- **Brightness:** Match device, Light or Dark. The sun/moon button stays as a shortcut.
- **Colors:** Standard, Color-blind friendly (blue, orange and purple) or High contrast. High contrast is picked automatically when the device asks for more contrast.

Status dots now also differ in shape: a circle for up to date, a triangle for delayed and a square for out of date.

**Pages:**
- **Feed status:** moves to a strip under the header.
- **Results:** a callsign block shows the licence class and a one-line summary, with the licence details beside it.
- **Labels:** "Last RF RX" is now "Last heard on RF".
- **Times:** terminal update times are shown in each visitor's own time zone.
- **Phones:** the lookups become tabs, and each terminal is its own block.
- **Copy:** the intro and the page description now say "every 15 minutes".

No web fonts, inline styles or inline scripts are added, so the security policy is unchanged. Without JavaScript, the Console look follows the system's light/dark setting.

**Tested** in headless Chrome:
- Both looks in light and dark with all three color sets, on the results, PC name and error pages.
- All text meets WCAG AA contrast.
- Phone and desktop layouts, with no sideways scrolling.
- Saving and reloading settings, "Match device", and closing the panel with Escape.
- JavaScript turned off.

**Pointing visitors to the change:** a "New look!" banner under the header explains the settings button, with a **Show me** button (which opens the settings) and a **Dismiss** button. A dot on the settings button marks it too. Both disappear for good once someone dismisses the banner or opens the settings. The banner stops appearing after `DISPLAY_HINT_UNTIL` (2027-03-01, in `inc/bootstrap.php`).

**Revision history:** new entries for the new look and the second gateway feed.


---
_Generated by [Claude Code](https://claude.ai/code)_

## #9 · Retire the old full-dump upload path; log standby uploads
*Merged 2026-12-01*

KF5BSZ now sends through the new feed, so the old full-dump upload path is no longer used.

- **Importer:** the `/backup/tmp` pg_dump conversion, the `dstar_import` scratch database and the old ranking rule are removed. Every upload's outcome is now logged, so a standby gateway's sends show up in `journalctl -t dstarquery-import`, not just in `feed_status`.
- **`sender/legacy/` removed.** It's still in the git history.
- **Docs:** the roadmap's feed step is marked done, and `FEED.md`, the senders example and the comments are updated. `INVENTORY.md` is marked as a historical record.

After merging, apply the importer with `--apply-system`. The leftovers on the server are removed by hand (the old `kf5bsz` account, `/backup`, `dbrestore`, the scratch database).

**Tested** in the sandbox:
- The primary's upload is imported.
- A standby upload is logged and kept.
- A bad-checksum upload is rejected.
- A run with nothing new stays silent.

---

## #8 · Local times for every visitor; a health dot per gateway in the footer
*Merged 2026-12-01*

**Local times:** "Database updated" now carries a machine-readable UTC time, and the site's script rewrites it in each visitor's own time zone and language (for example *Tue, Dec 1, 4:57 PM EST* in New York, or *12月2日(水) 6:57 JST* in Tokyo). Hovering shows the original Central time. Without JavaScript, the server's Central time, with its zone, still shows.

**Footer dots:** each gateway gets its own green, yellow or red dot. It's judged by that gateway's own send rhythm, or red if its last upload was rejected. The hover text and screen-reader label give the state in words.

`assets/theme.js` is renamed `assets/site.js`; it's still the only script.

**Tested** in headless Chrome:
- New York, London, Tokyo, Berlin and Chicago, each with its local language.
- JavaScript turned off.
- Green, yellow and red gateway dots, in light and dark mode.

---

## #7 · Standby failover, KF5BSZ hourly, setup-sender replaces the old cron line
*Merged 2026-12-01*

- **Standby failover:** each gateway's latest good upload is kept. If the live gateway sends nothing confirming its data for 30 minutes, the best standby copy with newer data takes over immediately. It doesn't wait for the backup's next upload, which with an hourly KF5BSZ could take over an hour, with the site showing red meanwhile. The primary takes back over on its first current upload.
- **KF5BSZ hourly:** its health-dot rhythm is now 60 minutes (green up to 75 minutes, yellow up to 3¼ hours, when its data is live).
- **`setup-sender.sh`** removes any old `dbbackup` line from root's crontab (keeping a copy), so KF5BSZ doesn't send on both schedules.

**Tested** in the sandbox:
- The backup is kept as standby while the primary is current.
- Primary silent for 35 minutes: the standby takes over with no new uploads.
- Primary returns: it takes back over.
- Standby older than the live data: no switch.
- One missed send: no switch.
- Health-dot thresholds for both gateways.
- The old cron line is removed once, and a second run changes nothing.

After merging, run `--apply-system` on the query server to install the new importer.

---

## #6 · Importer: prefer the primary gateway (WD5TR) while its data is current
*Merged 2026-12-01*

Choosing purely by newest data made the site flip to KF5BSZ at every half-hourly dump, which is taken about 10 minutes after WD5TR's latest send, and back again five minutes later. Each flip also cost a full conversion of KF5BSZ's 64 MB dump.

**Now:** gateways are ranked by their order in `/etc/dstarquery/feed-senders.conf` (first = primary), and KF5BSZ's legacy dumps come last. Data within 20 minutes of the freshest any gateway has counts as current, and among current data the most preferred gateway wins.
- A backup takes over only when the primary falls more than 20 minutes behind or goes quiet.
- The primary takes back over as soon as it's current again.
- Status messages say why an upload wasn't used.

**Tested** in the sandbox:
- Normal timing: WD5TR stays live.
- Primary 25 minutes behind: KF5BSZ takes over.
- Primary back within 20 minutes: it takes back over.
- Newer data and same data.
- Both gateways arriving in the same run.

After merging, run `--apply-system` once on the query server to install the new importer.

---

## #5 · Keep the gateway list server-only (no home hostnames in the repo)
*Merged 2026-12-01*

The gateway list (`/etc/dstarquery/feed-senders.conf`) records where gateways connect from, often a home connection, so it moves out of git:
- The deploy tool no longer manages it; it lives only on the query server.
- The repo has `server/feed/senders.conf.example` with a placeholder. `server/feed/senders.conf` is git-ignored, so the real list can't be committed by accident.
- The two example lines that named a home hostname are gone. The README's 1.0 checklist notes the earlier commit, which the planned fresh, squashed history drops.

---

## #4 · Feed v2: slim SFTP bundles, freshest-data importer, per-gateway status
*Merged 2026-12-01*

#### What this does
Replaces the full-dump feed with a slim, checked, redundant one. See `docs/FEED.md`.

- **Gateways** (`sender/dbbackup` v2) send only what the site shows: 6 columns of `sync_mng`, 2 of `sync_rip`, plus a manifest with checksums. That's about 3–4 MB instead of 64 MB, with no IP addresses or gateway user data. Uploads use SFTP under a temporary name and are renamed when complete.
- **Upload accounts** (`feed-<gateway>`) can only use SFTP into their own drop-off folder: no shell, no forwarding. Each key only works from that gateway's address, which is looked up from its hostname every hour.
- **The importer** replaces `dbrestore`. It runs every 2 minutes and picks the freshest good data from any gateway. It loads that into new tables, verifies them, and swaps them in within one transaction, so lookups never fail. It also accepts KF5BSZ's current full dumps and converts them, so KF5BSZ keeps working unchanged. Unused gateway tables are dropped, including the one with e-mail addresses and password hashes.
- **The site** shows which gateway the data came from and judges freshness by that gateway's interval (WD5TR 15 min, KF5BSZ 30). A footer line shows when each gateway last sent.
- **The deploy tool** handles the new system files. It applies SSH changes only if they pass `sshd -t` and leave admin logins' settings unchanged.

#### Rollout
1. Merge. The web pages deploy and fall back to the old timestamp file until the importer runs.
2. On the query server, run `--apply-system` **from the release folder**, so the new deploy tool installs the new files in one go (steps in the conversation).
3. On WD5TR, run `setup-sender.sh wd5tr 15` and register its key line in `server/feed/senders.conf` (a follow-up PR).

#### Tested (sandbox acting as both WD5TR and the query server)
Real SFTP upload; account lockdown (no commands, chroot, no forwarding, `from=` enforced); first import from gateway-shaped tables; legacy conversion; same, newer and older data, with failover both ways; 7 kinds of bad bundles rejected with live data untouched; 1,042 lookups during 5 imports with 0 failures; deploy-tool SSH checks (a syntax error and a root-login change were both undone).

---

## #3 · Lock down PostgreSQL logins; server cleanup script
*Merged 2026-12-01*

#### PostgreSQL lockdown
`pg_hba.conf` goes from "trust everyone" to two logins, both by Linux identity over the local socket:
- `postgres`: dbrestore (via `runuser`) and admins (`sudo -u postgres psql`)
- `apache`: the website's read-only role

Everything else is rejected, including every network connection. When `--apply-system` changes `pg_hba.conf`, it now checks both logins afterwards and puts the old file back if either fails.

#### Server cleanup (`deploy/server-cleanup.sh`, run once)
Interactive and safe to re-run. Each step checks first, and `dnf` shows exactly what it would remove and asks.
1. Confirms both database logins work after the lockdown. If not, it offers to restore the previous `pg_hba.conf` and stops.
2. Closes the Cockpit firewall opening (port 9090; Cockpit isn't running).
3. Removes the Cockpit packages.
4. Removes the unused snap copy of certbot, then snapd itself. This only happens if the EPEL certbot and its renewal timer are in place and no other snaps exist.
5. Removes the unused Apache `httpd`. This is skipped if `dnf` would also remove PHP or nginx.

#### Tested (sandbox)
- Lockdown applied: root, TCP, and cross-user logins are refused; dbrestore, the website and `web-role.sql` still work.
- A pg_hba that locks out the website is undone automatically, both by the deploy tool and by the cleanup script.
- The cleanup flow, using stand-ins for `dnf`, `rpm`, `snap` and `firewall-cmd`.

---

## #2 · Light/dark toggle, feed health dot, "by KE5BMS" byline
*Merged 2026-12-01*

#### Light/dark toggle
A sun/moon button at the top right of every page: a moon in light mode (switch to dark), a sun in dark mode (switch to light). First-time visitors get their system setting; a click is remembered in that browser. The small script runs before the page draws, so there's no flash of the wrong theme. Without JavaScript the button is hidden and the system setting still works. The Content-Security-Policy now allows scripts from this site only.

#### Feed health dot
Next to "Database updated", based on when the last good restore happened (gateways send every 30 minutes):

| | Label | Last good restore |
|---|---|---|
| 🟢 | Up to date | within 35 minutes |
| 🟡 | Delayed | 35–95 minutes (one or two syncs missed) |
| 🔴 | Out of date | over 95 minutes (three or more missed), plus the red banner |

The red banner used to appear after 2 hours; it now uses the same threshold as the red dot so they always agree. The thresholds are two constants in `inc/bootstrap.php`.

#### Tested
Headless Chrome against a sandbox copy of the server: toggle on click, reload and across pages, system light/dark, JavaScript off, no CSP errors, all three health states in light and dark, phone layout.

---

## #1 · Rewrite the site in lean PHP (safe queries, phone layout, dark mode, editable banner/history)
*Merged 2026-12-01*

#### What this changes

The three old PHP pages are replaced by a small, framework-free PHP site. **URLs stay the same**: `index.php?callsign=…` and `findCSfromName.php?pcname=…` work with GET or POST, so links and forms on other sites keep working. `/admins/` (a 2009 copy of the main page) now redirects to the main lookup.

##### Security
- Reads the database as the read-only `apache` role (set up in the previous step) over the local socket with no password. The superuser is never used.
- All queries are parameterized and all output is escaped. A strict Content-Security-Policy is sent.
- `backup.ts` is read as text, never run as PHP.

##### Editing without code
- `server/public_html/content/notice.txt`: banner at the top of every page; leave it empty to hide it.
- `server/public_html/content/history.txt`: revision history, carried over verbatim.
- An automatic "data may be out of date" banner appears after 2 hours without a successful feed restore.

##### Look
One small stylesheet: light/dark follows the visitor's system setting, and on phones the terminal rows turn into labelled cards. The real design comes later; this is a clean baseline.

#### Safety on merge
Merging deploys automatically. The deploy now also loads `health.php`, which only answers `OK` if the website can read the database as `apache`. If that fails (for example, an SELinux surprise), the deploy rolls back to the old pages by itself.

#### Tested
In a sandbox with nginx, php-fpm running as `apache`, PostgreSQL with peer-only authentication, and the real SSH deploy path. Covered: lookups (including old POST forms), escaping of a malicious PC name, LIKE-wildcard escaping, the `/admins/` redirect, direct access to `inc/` (404), banners (notice, empty notice, stale data), the callook.info card (person, club, unsafe link dropped), and the CSP header.

---
