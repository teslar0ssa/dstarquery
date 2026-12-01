# D*STAR Information Query (query.ke5bms.com)

Callsign ↔ registered-terminal and PC-name lookup for the D*STAR network, fed by gateway database dumps.

**Status: baseline.** Every file is an exact copy of what was running on 2026-12-01, so later changes show up as
clear diffs. See [docs/INVENTORY.md](docs/INVENTORY.md) for how it all fits together and what needs fixing.

## Layout

| Path | Installed to | Runs on |
|---|---|---|
| `server/public_html/` | `/home/query/public_html/` | query server |
| `server/backup/dbrestore` | `/backup/dbrestore` | query server (root cron) |
| `server/cron/root.crontab` | root's crontab | query server |
| `server/nginx/` | `/etc/nginx/` (`nginx.conf`, `default.d/php.conf`, `conf.d/php-fpm.conf`) | query server |
| `server/postgres/pg_hba.conf` | `/var/lib/pgsql/data/pg_hba.conf` | query server |
| `sender/dbbackup` | `/dstar/tools/dbbackup` | each sending gateway only |
| `sender/root.crontab` | root's crontab | each sending gateway only |
| `db/dstar_global.schema.sql` | (reference) gateway DB schema | |

`server/` is deployed only to the query server and `sender/` only to the gateways. `dbrestore` never goes to a gateway.

## Planned next steps

1. Fix the critical and high findings in `docs/INVENTORY.md`.
2. Redo the feed: per-sender upload folders, atomic uploads, only the 3 needed tables, restore into a staging
   database and then switch over, so a second gateway can feed in for redundancy.
3. Set up automatic deploys from GitHub to the server.
4. Move to supported versions (OS, PHP, PostgreSQL), add HTTPS and a new design.
