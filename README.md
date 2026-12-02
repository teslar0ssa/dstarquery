# D*STAR Information Query (query.ke5bms.com)

Callsign ↔ registered-terminal and PC-name lookup for the D*STAR network, fed by gateway database dumps.

**Status: baseline + deploy pipeline.** The site files are exact copies of what was running on 2026-12-01.
See [docs/INVENTORY.md](docs/INVENTORY.md) for how it all fits together and what needs fixing, and
[docs/DEPLOY.md](docs/DEPLOY.md) for how pushes to `main` reach the server.

## Editing the banner and revision history

Both are plain text files. Edit them on GitHub: open the file, click the pencil icon, change it, then
**Commit changes**. The site updates about a minute later, and works from a phone too.

- **Banner:** [`server/public_html/content/notice.txt`](server/public_html/content/notice.txt). Whatever
  isn't a `#` comment line shows in a yellow box at the top of every page; leave it empty to hide it.
- **Revision history:** [`server/public_html/content/history.txt`](server/public_html/content/history.txt).
  Add a line at the top, like `12/24/2026 - What changed.`

Next to "Database updated" a dot shows feed health. Gateways send every 30 minutes:
🟢 **Up to date** means the last good restore was within 35 minutes; 🟡 **Delayed** means one or two
syncs were missed (up to 95 minutes); 🔴 **Out of date** means three or more were missed, and a red
"data may be out of date" banner also appears. The thresholds are `FEED_LATE_AFTER` and
`FEED_STALE_AFTER` in `server/public_html/inc/bootstrap.php`.

A sun/moon button in the header switches between light and dark mode. Visitors start with their
system's setting, and a click is remembered in that browser.

## Layout

| Path | Installed to | Runs on |
|---|---|---|
| `.github/workflows/deploy.yml` | GitHub Actions: checks every PR and push; deploys `main` | GitHub |
| `deploy/dstarquery-deploy` | `/usr/local/sbin/dstarquery-deploy` (root:root, 700) | query server |
| `deploy/sudoers-dstarquery-deploy` | `/etc/sudoers.d/dstarquery-deploy` | query server |
| `deploy/setup-server.sh` | run once by hand | query server |
| `server/public_html/` | `/home/query/public_html/` | query server |
| `server/sbin/dstarquery-import` | `/usr/local/sbin/dstarquery-import` (root:root, 700) | query server (root cron, every 2 min) |
| `server/sbin/dstarquery-feed-accounts` | `/usr/local/sbin/dstarquery-feed-accounts` | query server (root cron, hourly) |
| `server/feed/senders.conf.example` | format for `/etc/dstarquery/feed-senders.conf` (which gateways may upload; kept only on the server) | query server |
| `server/ssh/60-dstarquery-feed.conf` | `/etc/ssh/sshd_config.d/`: SFTP-only upload accounts | query server |
| `server/sbin/dstarquery-stats` | `/usr/local/sbin/`: hourly usage counts from nginx's logs for `stats.php` (no IPs kept) | query server |
| `server/logrotate/nginx` | `/etc/logrotate.d/nginx`: daily rotation of the web server's logs, two weeks kept | query server |
| `server/cron/root.crontab` | root's crontab | query server |
| `server/nginx/` | `/etc/nginx/` (`nginx.conf`, `default.d/php.conf`, `conf.d/php-fpm.conf`) | query server |
| `server/postgres/pg_hba.conf` | `/var/lib/pgsql/data/pg_hba.conf` | query server |
| `sender/dbbackup` | `/dstar/tools/dbbackup`: export + upload, scheduled in `/etc/cron.d/dstarquery-sender` | each sending gateway |
| `sender/setup-sender.sh` | run once by hand on a gateway | each sending gateway |
| `db/dstar_global.schema.sql` | (reference) gateway DB schema | |
| `tools/inventory.sh` | run by hand: `sudo bash inventory.sh` | any server, read-only snapshot for troubleshooting |

`server/` is deployed only to the query server and `sender/` only to the gateways. See [docs/FEED.md](docs/FEED.md)
for how gateway data reaches the site.

## Roadmap

1. **Patch the current server.** Done 2026-12-01 (`dnf upgrade`, reboot).
2. **Deploy from GitHub.** A push to `main` updates the server. Done 2026-12-01.
3. **HTTPS** for `query.ke5bms.com` (Let's Encrypt), with HTTP redirected to HTTPS. Done 2026-12-01.
4. **Security fixes** from `docs/INVENTORY.md`. Done 2026-12-01: read-only database role, PHP rewrite,
   `/admins/` removed, pg_hba lockdown, unused packages removed (`deploy/server-cleanup.sh`).
5. **New feed.** Done 2026-12-01 (docs/FEED.md): slim CSV bundles over SFTP-only accounts,
   freshest-data-wins import with an atomic swap, standby failover, per-gateway status on the site.
   WD5TR is the primary (every 15 minutes); KF5BSZ is the standby (hourly, to save its metered link).
   The old full-dump upload path was retired the same day.
6. **New design.**
7. **Build a fresh server from this repo's instructions** (EL10), switch DNS, and retire this one.
   This also proves anyone can run their own copy.

### Before making the repo public (1.0)

- Publish with a fresh, squashed history (or scrub it with `git filter-repo`). `docs/INVENTORY.md` in the
  current history contains this server's IP and its security findings.
- Check the history for hostnames, keys and passwords. Known: an early commit had a home hostname in two
  example lines, and `docs/INVENTORY.md` has the query server's IP. A fresh squashed history drops both.
- Site-specific settings stay out of git: `/etc/dstarquery/feed-senders.conf` lives only on the server.
- Add a setup guide for people running their own copy. (The LICENSE, MIT, is already in place.)
