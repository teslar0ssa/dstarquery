# Running your own copy

This guide sets up a D*STAR Information Query site from scratch: a small Linux server that runs the website,
fed by one or more ICOM D*STAR gateways that you administer. It follows the same steps used for
query.ke5bms.com.

> Written for **AlmaLinux or Rocky Linux 9** (also CentOS Stream 9). Version 10 should work the same way; it
> will be confirmed when query.ke5bms.com itself moves to a new EL10 server. If a step doesn't match
> what you see, please open an issue.

## How the pieces fit

```
 ICOM gateway(s)                                   Query server (this repo's server/ + deploy/)
 ─────────────────                                 ─────────────────────────────────────────────
 sender/dbbackup, from cron                        dstarquery-import (cron, every 2 min)
   exports 2 tables as CSV + checksums ── SFTP ──►   checks each upload, picks the freshest data from the
   (a few MB, every 15–60 min)          (port 22)     preferred gateway, swaps it into PostgreSQL
                                                   nginx + PHP-FPM: the website, read-only database role
 Your fork on GitHub                               dstarquery-stats (cron, hourly): usage counts from logs
   push to main ── GitHub Actions ── ssh ───────►  dstarquery-deploy: installs web files, health check,
                                                     rollback; system files only with an admin's OK
```

You need:

- **A server** with a public IP and a DNS name (for example `query.example.org`). One CPU, 1–2 GB of
  RAM and 20 GB of disk are plenty. Ports 80 and 443 must be reachable from the internet, and port 22 from
  your gateways (they upload over SFTP).
- **At least one ICOM D*STAR gateway** (G2/G3 software, with its PostgreSQL `dstar_global` database) where
  you have `sudo`, and which can reach the server on port 22.
- **A GitHub account**, to fork this repo and deploy with GitHub Actions. (Deploying without GitHub is
  covered at the end.)

Commands below marked **server** run on the query server as root (`sudo -i` first); **gateway** commands
run on a gateway. Type long commands as one line.

## 1. Fork the repo and make it yours

Fork https://github.com/teslar0ssa/dstarquery on GitHub, then change the values that name the original
site. Every place is listed here; `grep -rn "query.ke5bms.com" .` finds the hostnames.

| File | What to change |
|---|---|
| `server/public_html/inc/bootstrap.php` | `SITE_NAME`, `SITE_URL`, `SOURCE_URL` (your fork), `SITE_TIMEZONE`, and `FEED_INTERVALS` (your gateways' names and send intervals) |
| `server/public_html/inc/layout.php` | The byline ("by KE5BMS"), the footer links (status page, etc.) and the copyright line. Please keep the credits to the original authors. |
| `server/public_html/content/notice.txt`, `history.txt` | Your own banner (or none) and revision history |
| `server/nginx/nginx.conf` | `server_name` (twice), the HTTPS redirect, and the two certificate paths |
| `server/sbin/dstarquery-stats` | `TZ` (your time zone) and `OWN_HOSTS` (your hostname) |
| `deploy/dstarquery-deploy`, `deploy/setup-server.sh`, `deploy/setup-https.sh` | `SITE_HOST` / `DOMAIN`, and the GitHub address printed by `setup-server.sh` |
| `sender/dbbackup`, `sender/setup-sender.sh` | `QUERY_HOST` (and `QUERY_PORT` if SSH isn't on 22) |
| `.github/workflows/deploy.yml` | Nothing: set a repository **variable** `DEPLOY_HOST` to your hostname instead (Settings → Secrets and variables → Actions → Variables) |
| `LICENSE` | Add your name to the copyright line if you like; the original notice must stay |

If your site files won't live in `/home/query/public_html`, also change `DOCROOT` in the deploy tool,
`WEBROOT` in `setup-https.sh` and `dstarquery-import`, and `root` in `nginx.conf`. It's simpler to keep it.

In your fork, open the **Actions** tab and enable workflows (GitHub turns them off in new forks).

## 2. Prepare the server

**server:**

```
dnf -y upgrade
dnf -y install epel-release
dnf -y install nginx php-fpm php-pgsql postgresql-server git rsync curl python3 logrotate policycoreutils-python-utils
postgresql-setup --initdb
systemctl enable --now postgresql php-fpm nginx logrotate.timer
firewall-cmd --permanent --add-service=http --add-service=https && firewall-cmd --reload
```

`epel-release` provides `certbot` for HTTPS later (on RHEL itself, enable EPEL as Red Hat documents).
Reboot if the upgrade installed a new kernel.

The site's files belong to a `query` user, and SELinux must allow the web server to read them and to reach
the database and callook.info:

```
useradd -m query
chmod 711 /home/query
install -d -o query -g query -m 755 /home/query/public_html
semanage fcontext -a -t httpd_sys_content_t "/home/query/public_html(/.*)?"
restorecon -R /home/query/public_html
setsebool -P httpd_can_network_connect on httpd_can_network_connect_db on
```

Create the database and the website's read-only login (`apache`, the user PHP-FPM runs as; it logs in by
operating-system identity, so there is no password to manage):

```
git clone https://github.com/YOUR-NAME/dstarquery.git /root/dstarquery
runuser -u postgres -- createdb dstar_global
runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 -d dstar_global < /root/dstarquery/server/postgres/web-role.sql
```

The tables are created by the first gateway upload.

## 3. Serve the site over plain HTTP for now

The finished nginx config needs the HTTPS certificate, which needs the site to answer on HTTP first. This
temporary config bridges the gap. **server** (with your hostname):

```
sed "s/SITE_HOST/query.example.org/" /root/dstarquery/deploy/nginx-bootstrap.conf > /etc/nginx/conf.d/dstarquery-bootstrap.conf
nginx -t && systemctl reload nginx
```

## 4. Connect GitHub deploys

**server:**

```
bash /root/dstarquery/deploy/setup-server.sh
```

It creates a locked-down `deploy` user whose key can only run the deploy tool, installs the tool, turns on
nightly log rotation, and prints two values. Add them in your fork under Settings → Secrets and variables →
Actions → **New repository secret**:

- `DEPLOY_SSH_KEY`: the whole private key, including the `BEGIN` and `END` lines (shown only once)
- `DEPLOY_KNOWN_HOSTS`: the one line under it

Then **Actions → Check and deploy → Run workflow**. The log should end with `OK: <release> is live`, and
`http://query.example.org/` shows the site (with no data yet). From now on, every push to `main` that
changes `server/` or `deploy/` deploys automatically; see [DEPLOY.md](DEPLOY.md).

## 5. Turn on HTTPS and install the system files

**server:**

```
bash /var/lib/dstarquery/releases/$(cat /var/lib/dstarquery/current)/deploy/setup-https.sh
rm /etc/nginx/conf.d/dstarquery-bootstrap.conf
/usr/local/sbin/dstarquery-deploy --apply-system
```

`setup-https.sh` gets a Let's Encrypt certificate (it asks for an e-mail address) and sets up automatic
renewal. `--apply-system` then shows every system file it will install and asks before changing anything:
the HTTPS nginx config, the importer, the gateway-account and stats scripts, the SFTP rules for sshd, the
locked-down PostgreSQL login rules, log rotation and root's cron jobs. It tests each change (nginx, sshd and
the database logins) and puts the old version back if a test fails. If the nginx test fails, put the
bootstrap file back and reload nginx to keep the site up while you look into it.

`https://query.example.org/` now serves the site, and `http://` redirects to it.

## 6. Add your gateways

On each **gateway**, copy the repo's `sender/` folder over (for example
`scp -r sender you@gateway:`), then:

```
sudo bash sender/setup-sender.sh mygw 15
```

`mygw` is the gateway's name on your site (lower case), and `15` is how often it sends, in minutes (5, 10,
15, 20, 30 or 60). The script installs the sender, makes an upload key, records your server's host key
(compare the fingerprint it prints with `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` on the server),
schedules the sends and does a test export. It ends by printing a line like
`mygw  <home-hostname>  ssh-ed25519 AAAA...`.

On the **server**, create the gateway list once, add that line with the hostname or IP address the
gateway's uploads come from, and create its upload account:

```
install -D -m 644 /root/dstarquery/server/feed/senders.conf.example /etc/dstarquery/feed-senders.conf
vi /etc/dstarquery/feed-senders.conf
/usr/local/sbin/dstarquery-feed-accounts
```

(Prefer a simpler editor? `dnf -y install nano`, then use `nano` instead of `vi`.)

The list stays on the server and out of git, because it says where your gateways connect from. The first
line is the primary gateway; the others are backups that take over if it goes quiet. Make sure each
gateway's interval is in `FEED_INTERVALS` (step 1), so the health dot judges it fairly.

Within a few minutes of the gateway's next send, `journalctl -t dstarquery-import` on the server shows the
import, and lookups work. [FEED.md](FEED.md) explains the feed, failover and troubleshooting in detail.

## 7. Check everything

| Check | Expect |
|---|---|
| Look up a callsign registered on your gateway | Its gateways and terminals |
| `systemctl is-active postgresql php-fpm nginx` | `active` three times |
| `systemctl is-enabled logrotate.timer certbot-renew.timer` | `enabled` twice |
| `runuser -u postgres -- psql -d dstar_global -c "select sender, live, last_result from feed_status"` | Each gateway, one of them live |
| The **Site stats** link in the footer, after an hour | Today's numbers |
| `/usr/local/sbin/dstarquery-deploy --status` | The live release, and "all system files match" |

If the website can't reach the database or callook.info, look for SELinux denials with
`ausearch -m avc -ts recent`.

## Deploying without GitHub

The deploy tool takes a release on standard input, so you can deploy from a copy of the repo on the
server. **server:**

```
cd /root/dstarquery && git pull
rm -rf /tmp/release && mkdir /tmp/release && cp -r server deploy /tmp/release/
echo "commit=$(git rev-parse HEAD)" > /tmp/release/VERSION
tar -czf - -C /tmp/release . | /usr/local/sbin/dstarquery-deploy
```

(`setup-server.sh` is still needed once, to install the deploy tool; skip its GitHub secrets.) System files
then go through `--apply-system` as above.

## Day to day

- **Banner and revision history:** edit `server/public_html/content/notice.txt` or `history.txt` on GitHub
  and commit; the site updates a minute later.
- **Changes to system files** (nginx, cron, scripts): push, then on the server
  `sudo /usr/local/sbin/dstarquery-deploy --apply-system`. Details in [DEPLOY.md](DEPLOY.md).
- **Adding or removing a gateway:** [FEED.md](FEED.md).
