# D*STAR Information Query

**Look up what the D*STAR network has registered for a ham radio callsign**: which gateways hold its
registration, each of its terminals, where each was last heard on RF, and its PC name. Live at
**https://query.ke5bms.com**.

It's useful to D*STAR users checking their own registration, and to gateway administrators diagnosing
registration problems or making sure a new request isn't a duplicate. A second lookup finds the callsign
behind a PC name.

<p>
  <img src="docs/images/lookup-desktop.png" alt="A callsign lookup in the Clean look, light mode: a red warning that the callsign is registered on two gateways, then its licence details, the gateways it is registered at and its three terminals" width="640">
  <img src="docs/images/lookup-phone.png" alt="The same lookup on a phone in the Console look, dark mode: the warning and the callsign panel" width="200">
</p>

*(Sample data for the placeholder callsign N0CALL, set up to show the duplicate-registration warning.)*

## Features

- **Callsign and PC-name lookups** from the D*STAR registration database, with licence details for US
  callsigns from [callook.info](https://callook.info). Times show in each visitor's own time zone.
- **Registration check:** a red warning when a callsign is registered on more than one gateway (which
  breaks callsign routing), with what to do about it, and a green note when a callsign isn't registered
  anywhere and appears clear to register.
- **Fed by several gateways at once.** Each sends a small export (a few MB) over SFTP every 15–60 minutes.
  The site shows the preferred gateway's data while it's current, and switches to a backup automatically
  if it falls behind or goes quiet. Every upload is checked before it's used, and the new data is swapped
  in all at once, so lookups never see a half-loaded database.
- **Feed health at a glance:** a status dot for the site and for each gateway (● up to date, ▲ delayed,
  ■ out of date), plus a warning banner if the data gets stale.
- **Display settings:** Clean or Console look, light or dark (or match the device), and standard,
  color-blind-friendly or high-contrast colors. All combinations meet WCAG AA contrast. Works on phones.
- **Site stats** without tracking: daily visitors, searches, busiest hours and where visitors come from,
  counted from the web server's own logs. No cookies, and no IP addresses or searched callsigns are kept.
- **Easy to run:** the banner and revision history are text files you can edit on GitHub. Changes to the
  site deploy about a minute after they're pushed, with a health check and automatic rollback.
- **Small and locked down:** plain PHP and one small script, no frameworks or web fonts, a strict
  Content-Security-Policy, a read-only database login, and upload accounts limited to SFTP into one folder.
  query.ke5bms.com runs on a server with 2 GB of RAM.

## Run your own copy

[docs/SETUP.md](docs/SETUP.md) walks through it: a small AlmaLinux/Rocky Linux server, one or more ICOM
D*STAR gateways you administer, and a fork of this repo for automatic deploys.

## How it works

```
 ICOM gateway(s)                                   Query server
 ─────────────────                                 ─────────────────────────────────────────────
 sender/dbbackup (cron)                            dstarquery-import (cron, every 2 min)
   exports 2 tables as CSV + checksums ── SFTP ──►   checks uploads, picks the preferred current data,
                                                     swaps it into PostgreSQL in one transaction
                                                   nginx + PHP-FPM: the website (read-only database login)
 GitHub                                            dstarquery-stats (cron, hourly): usage from nginx's logs
   push to main ── Actions: checks ── ssh ───────► dstarquery-deploy: web files, health check, rollback;
                                                     system files only after an admin reviews them
```

| Document | What's in it |
|---|---|
| [docs/SETUP.md](docs/SETUP.md) | Setting up your own copy, from a bare server |
| [docs/DEPLOY.md](docs/DEPLOY.md) | How pushes reach the server, applying system-file changes, rollbacks |
| [docs/FEED.md](docs/FEED.md) | The gateway feed: what's sent, checks, preference and failover, adding a gateway |
| [docs/CHANGELOG.md](docs/CHANGELOG.md) | How the project got here, change by change |
| [docs/INVENTORY.md](docs/INVENTORY.md) | How the original site ran before the rewrite (historical) |

## Editing the banner and revision history

Both are plain text files. On GitHub, open the file, click the pencil icon, make the change and **Commit
changes**. The site updates about a minute later; this works from a phone too.

- **Banner:** [`server/public_html/content/notice.txt`](server/public_html/content/notice.txt). Lines that
  aren't `#` comments show in a box at the top of every page; leave it empty to hide the box.
- **Revision history:** [`server/public_html/content/history.txt`](server/public_html/content/history.txt).
  Add a line at the top, like `12/24/2026 - What changed.`

## Repository layout

| Path | Installed to | Runs on |
|---|---|---|
| `server/public_html/` | `/home/query/public_html/`: the website (PHP 8.0 or later) | query server |
| `server/sbin/dstarquery-import` | `/usr/local/sbin/`: loads gateway uploads (root cron, every 2 min) | query server |
| `server/sbin/dstarquery-feed-accounts` | `/usr/local/sbin/`: SFTP accounts for the gateways (root cron, hourly) | query server |
| `server/sbin/dstarquery-stats` | `/usr/local/sbin/`: usage counts for the stats page (root cron, hourly) | query server |
| `server/feed/senders.conf.example` | format of `/etc/dstarquery/feed-senders.conf`, the gateway list (kept only on the server) | query server |
| `server/nginx/` | `/etc/nginx/`: HTTPS site, security headers, PHP | query server |
| `server/postgres/` | `pg_hba.conf` (database logins) and `web-role.sql` (the website's read-only login) | query server |
| `server/ssh/60-dstarquery-feed.conf` | `/etc/ssh/sshd_config.d/`: SFTP-only upload accounts | query server |
| `server/logrotate/nginx` | `/etc/logrotate.d/nginx`: daily log rotation, two weeks kept | query server |
| `server/cron/root.crontab` | root's crontab | query server |
| `deploy/` | the deploy tool and its sudoers rule, plus one-time setup scripts | query server |
| `.github/workflows/deploy.yml` | checks every pull request; deploys `main` | GitHub Actions |
| `sender/` | `dbbackup` (export and upload) and `setup-sender.sh` (one-time setup) | each gateway |
| `db/dstar_global.schema.sql` | reference: the ICOM gateway database schema | |
| `tools/inventory.sh` | read-only snapshot of a server, for troubleshooting | any server |

## Contributing

Issues and pull requests are welcome. Pull requests get the same checks as deploys (`php -l` and
shellcheck). A few house rules keep the site small: no frameworks, build steps or web fonts; PHP must
run on 8.0; no inline styles or scripts (the Content-Security-Policy forbids them); and anything shown on a
page must pass WCAG AA contrast in every display setting.

## Roadmap

- Move query.ke5bms.com to a fresh EL10 server built with [docs/SETUP.md](docs/SETUP.md), which also
  proves the guide.

## Credits and license

Original codebase © 2009–2012 William Stillwell, KI4SWY. Rewrite and maintenance © 2012–2026 Dave
Kleinatland, KE5BMS. Released under the [MIT License](LICENSE).

The repository was published on 2026-12-01 with its full history, except that a home hostname which
appeared in two example lines of one early commit was replaced with `home.example.net`.
