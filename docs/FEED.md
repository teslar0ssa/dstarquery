# How gateway data reaches the site

```
 Gateway (WD5TR, KF5BSZ, ...)                       query.ke5bms.com
 ────────────────────────────                       ──────────────────────────────────────────────
 cron /etc/cron.d/dstarquery-sender                 sshd: account feed-<gw> = SFTP only, locked into
   /dstar/tools/dbbackup                                  /srv/dstarquery-feed/feed-<gw>/incoming,
     export 2 tables, needed columns only (CSV)           key accepted only from the gateway's address
     manifest: sender, export time, rows, sha256
     <gw>-<time>.tar.gz  ──── SFTP ──── put .part, rename ──►  incoming/
                                                    cron */2  /usr/local/sbin/dstarquery-import
                                                      newest upload per gateway → checks → preferred current data wins
                                                      load new tables → verify → swap in one transaction
                                                      public.feed_status → health dot + "Gateway feeds" footer
 KF5BSZ (legacy, until migrated):
   full pg_dump + backup.ts + backup.tmp ── scp ──► /backup/tmp  → converted by the importer, same checks
```

## What is sent

Only what the site shows, from rows not marked deleted:

| File | Columns |
|---|---|
| `sync_mng.csv` | last_mod_time, target_cs, user_cs, regist_rp_cs, zonerp_cs, pc_hostname |
| `sync_rip.csv` | user_cs, regist_rp_cs |
| `manifest.txt` | format, sender, exported_at, row counts, SHA-256 of each CSV |

Nothing else leaves a gateway: no IP addresses, no `unsync_*` tables (one holds e-mail addresses and password
hashes), no gateway list. A bundle is about 3–4 MB, compared with the 64 MB full dump KF5BSZ sends today.

## How the importer decides

- A gateway's identity is the account its upload arrived through. A bundle claiming to be from another gateway
  is rejected.
- Rejected outright: anything but the three files, links, bad checksums, fewer than 1,000 terminals, an export
  time in the future or over 30 days old, or data timestamps in the future.
- How recent a gateway's data is means its newest `last_mod_time`, so a gateway whose sync has stalled
  looks old even if it keeps exporting.
- **Preference:** gateways are ranked by their order in `/etc/dstarquery/feed-senders.conf` (first = primary).
  KF5BSZ's legacy dumps rank last. Data within 20 minutes of the freshest any gateway has is "current", and
  among current data the most preferred gateway wins. So WD5TR stays live through normal timing
  differences. A backup takes over only when the primary falls more than 20 minutes behind or goes quiet,
  and the primary takes back over as soon as it's current again.
- **Standby copies and quick failover:** each gateway's latest good upload is kept. If the live gateway sends
  nothing confirming its data for 30 minutes (two missed WD5TR sends), the best standby copy with newer data
  takes over right away, without waiting for the backup's next upload.
- Importing means loading new tables and swapping them in (about 1 second; lookups just wait a moment,
  never fail). Same data as the site shows: recorded as confirming the site is current, which keeps the
  health dot green. Otherwise the upload is recorded as older, or as newer-but-not-preferred, and not used.
- If a gateway stops sending, the others keep the site updating. The footer lists each gateway with a
  green/yellow/red dot (its own send rhythm; red also when its last upload was rejected) and when it last sent.

Every outcome is in `public.feed_status` and the journal:

```
journalctl -t dstarquery-import            # imports, rejections
journalctl -t dstarquery-feed-accounts     # upload accounts, allowed addresses
sudo -u postgres psql -d dstar_global -c 'select * from feed_status'
```

On a gateway: `journalctl -t dstarquery-sender`. Test without sending: `sudo /dstar/tools/dbbackup --dry-run`.

## Adding a gateway

1. On the gateway, from a copy of the repo's `sender/` folder: `sudo bash setup-sender.sh <name> [minutes]`.
   It installs the sender, creates the upload key, records the query server's host key (compare the
   fingerprint it prints with `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` on the query server), schedules
   the sends, does a dry run, and prints a line for `senders.conf`.
2. On the query server, add that line to `/etc/dstarquery/feed-senders.conf` with the hostname or IP the
   uploads come from, then run `sudo /usr/local/sbin/dstarquery-feed-accounts`. This file is deliberately
   **not** in git: it says where your gateways connect from. `server/feed/senders.conf.example` shows the format.
3. Put it in preference order in `feed-senders.conf` (first line = primary). Current setup: WD5TR (every
   15 minutes) is primary, KF5BSZ (hourly, metered link) is the backup.
4. Add its send interval to `FEED_INTERVALS` in `server/public_html/inc/bootstrap.php` if it isn't 30 minutes,
   so the health dot judges it correctly (green up to one interval + 15 minutes, yellow up to three
   intervals + 15, then red with a banner).

To remove a gateway, delete its line: its key stops working at the next accounts run, and its files are kept.
