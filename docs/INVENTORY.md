# How query.ke5bms.com runs today

Captured 2026-12-01 from `inventory.sh` on the server, before any changes: a historical record.
The files described here have since been replaced. The old full-dump upload (`dbbackup` → `/backup/tmp`
→ `dbrestore`) was retired on 2026-12-01; gateways now send through the new feed (docs/FEED.md), and the
original scripts remain in this repo's git history.

## The big picture

```
 Gateway "kf5bsz" (ICOM, dstar_global DB)            query.ke5bms.com (CentOS Stream 9)
 ───────────────────────────────────────            ─────────────────────────────────────
 root cron :00 and :30                               root cron :15 and :45
   /dstar/tools/dbbackup                               /usr/local/sbin/dbrestore  (was /backup/dbrestore)
     pg_dump -Ft dstar_global  (whole DB, ~64 MB)        if /backup/tmp/backup.tmp exists:
     write backup.tmp (flag) + backup.ts (time)            delete flag
     scp ×3 as kf5bsz@query ──────────────────────►        copy backup.ts → public_html/
         /backup/tmp/backup.tar                            pg_restore -c into dstar_global
         /backup/tmp/backup.tmp
         /backup/tmp/backup.ts                         nginx :80 → php-fpm (user apache)
                                                         → PHP pages → PostgreSQL 13 (localhost)
                                                           as superuser "postgres", no password
```

## Server

| Item | Value |
|---|---|
| OS | CentOS Stream 9, kernel 5.14.0-105 |
| Last package update | **2022-06-07**. Nothing has been updated since. |
| Hardware | 1 vCPU, 1.7 GB RAM, 27 GB disk (13 GB used) |
| Public IP | 63.112.139.245 |
| Web | nginx 1.20.1, default config with `root /home/query/public_html`, port 80 only |
| PHP | php-fpm 8.0.13, pool runs as `apache`; `display_errors=Off`, `expose_php=On` |
| Database | PostgreSQL 13.5, listening on localhost only, one DB `dstar_global` |
| SSH | keys only, root login off |
| Firewall | firewalld: ssh, 80/tcp, cockpit |
| SELinux | Enforcing. Docroot labeled `httpd_sys_content_t` by a `semanage fcontext` rule; `httpd_enable_homedirs` is off. |
| Installed, unused | Apache `httpd` (not running); snapd + certbot snap (no TLS set up, 443 closed) |

Accounts: `ke5bms` (admin, 2 SSH keys), `kf5bsz` (feed uploads, 1 key from `root@kf5bsz`,
**full bash shell**), `query` (owns the docroot), `postgres`.

## Website (`server/public_html/`)

| File | What it does | Tables |
|---|---|---|
| `index.php` | Callsign lookup. Pulls licence info from callook.info (HTTP, on every lookup), then registered repeaters and terminals. Shows `backup.ts` as the "DB timestamp". | `sync_rip`, `sync_mng` |
| `findCSfromName.php` | PC-name prefix search (top 10) | `sync_mng` |
| `admins/index.php` | "Admin only" callsign lookup that also shows gateway IPs. **No access control.** | `sync_rip`, `sync_mng`, `sync_gip` |
| `history.inc` | Revision history included by `index.php` | |
| `backup.ts` | Written by `dbrestore` every 30 min. Not in the repo. | |

The database (`db/dstar_global.schema.sql`, schema only):

| Table | Rows | Size | Used by the site |
|---|---|---|---|
| sync_mng | 217,573 | 44 MB | yes |
| unsync_mng | 217,573 | 22 MB | no |
| sync_rip | 117,417 | 19 MB | yes |
| sync_gip | 18,199 | 2.3 MB | yes (admin page) |
| unsync_gip | 18,199 | 2.0 MB | no |
| unsync_user_mng | 50 | 96 kB | no. Contains e-mail addresses and password hashes of the gateway's local registrations. |
| unsync_user_claim, unsync_multicast_mng | 0 | | no |

## Data feed contract (current)

- The sender writes three fixed filenames into `/backup/tmp/` on the query server: `backup.tar` (a `pg_dump -Ft`
  of the *entire* gateway DB), `backup.tmp` (an empty "new dump ready" flag) and `backup.ts` (`date` output followed by `-kf5bsz`).
- The receiver checks for the flag 15 minutes after each send, deletes it, publishes the timestamp, then
  runs `pg_restore -c -O`, which **drops and recreates the live tables**.
- Neither side checks for errors or writes a log. The timestamp is published before the restore runs,
  so it changes even when the restore fails.

## Findings, most serious first

1. **Critical (FIXED 2026-12-01): root ran a script that the feed account could edit.** `/backup` and
   `/backup/dbrestore` were owned by `kf5bsz`, and root's crontab ran `/backup/dbrestore` every 30 minutes, so
   anyone holding the gateway's root key could become root here. The fix: the script moved to
   `/usr/local/sbin/dbrestore` (root:root, 700), root's cron now calls that path, and `/backup` is owned by root.
   `kf5bsz` still owns `/backup/tmp`, where uploads land.
2. **High (FIXED: the website uses a read-only role; pg_hba allows only peer logins for `postgres` and `apache`, everything else rejected): the website connected as the database superuser with no password.** `pg_hba.conf` trusts every local
   connection, and the PHP pages connect as `postgres`. Any PHP bug gives an attacker full control of the
   database and a shell as `postgres` (via `COPY … PROGRAM`).
3. **High (FIXED: `dbrestore` strips it to timestamp characters, and the rewrite no longer `include`s it): the uploaded timestamp file runs as PHP.** `index.php` uses `include('backup.ts')`, so anything the
   sender puts in that file runs as code in the web app.
4. **Medium (FIXED by feed v2 for new senders; KF5BSZ's legacy dump is converted on arrival and the extra tables dropped): personal data is copied with no need for it.** The full dump brings over `unsync_user_mng`
   (e-mail addresses and password hashes) and users' PC IP addresses (`sync_mng.pc_ipaddr`). The site needs only
   `sync_mng`, `sync_rip` and `sync_gip`, and not their IP columns.
5. **Medium: no updates since June 2022.** Upstream support for PHP 8.0 (Nov 2023) and PostgreSQL 13
   (2025-11-13) has ended, but EL9 ships PHP 8.0, PostgreSQL 13 and nginx 1.20 as full-life application streams
   with backported fixes. A `dnf update` brings them current until CentOS Stream 9 itself ends on 2027-05-31.
6. **Medium (FIXED by the rewrite: all output escaped, all queries parameterized, CSP header): output isn't escaped (XSS).** Database values such as `pc_hostname` and data from callook.info are
   echoed into the HTML as-is. SQL is built by joining strings. User input is restricted to `A-Z0-9` by a regex,
   so I found no direct SQL injection, but `termcount()` joins values read from the database straight into a query.
7. **Medium (FIXED: removed; `/admins/` now redirects to the main lookup): the "admin only" page is public** at `/admins/`.
8. **Low/ops (FIXED by feed v2, see docs/FEED.md): the feed is fragile.** Lookups fail while a restore runs, because the tables are dropped first. Uploads
   aren't atomic, and nothing is checked or logged. The fixed filenames make a second sender impossible.
9. **Low (HTTPS FIXED 2026-12-01): no HTTPS; `expose_php` on; callook.info fetched over plain HTTP on every lookup.**
   HTTPS now comes from Let's Encrypt with auto-renewal; HTTP redirects to HTTPS; HSTS is on; nginx hides the
   nginx/PHP version headers. The callook.info fetch is still open (it goes with the rewrite).
10. **Note (FIXED 2026-12-01): scanners probe for `/.git/config`, `.env` and similar.** nginx now denies all
    dotfiles except `/.well-known/`, and deploys copy only `server/public_html` into the web root.

## Not in this repo

Database contents, `backup.tar` and `backup.ts`. The query server itself has no backups, but everything on it
can be rebuilt from this repo plus the next feed upload.
