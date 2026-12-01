# Deploying to the query server

## How it works

```
push to main ──► GitHub Actions: php -l + shellcheck ──► package server/ + deploy/ + VERSION
                                                              │  ssh deploy@query.ke5bms.com  (tarball on stdin)
                                                              ▼
                         /usr/local/sbin/dstarquery-deploy   (forced command, via sudo, no arguments)
                           1. checks the upload: size, plain files only, no ../ paths, has VERSION + index.php
                           2. stores it in /var/lib/dstarquery/releases/<date>-<commit>
                           3. copies server/public_html into /home/query/public_html (keeps backup.ts),
                              fixes owner + SELinux labels, reloads php-fpm
                           4. loads the home page and the PC-name page from the server itself;
                              if either fails, puts the previous release back and marks this one -FAILED
                           5. lists any system files (nginx, cron, dbrestore, pg_hba, sudoers, the deploy
                              script) that differ from the release, and leaves them alone
```

**GitHub can only change web files.** System files run as root or configure services, so they only change
when an admin on the server runs `sudo /usr/local/sbin/dstarquery-deploy --apply-system`, reviews the diff and answers `y`.
The GitHub key can't open a shell, run any other command, pass options or forward ports. The `deploy` user
can't log in with a password or use sudo for anything else.

Deploys run when a push to `main` changes `server/`, `deploy/` or the workflow. Pull requests get the checks
only. The **Run workflow** button on the Actions tab deploys on demand.

## One-time setup

Do this after the `dnf upgrade` and reboot.

1. Copy the `deploy/` folder to the server from your desktop:
   ```
   git clone https://github.com/teslar0ssa/dstarquery.git    # first time; afterwards: git pull
   cd dstarquery
   scp -r deploy ke5bms@query.ke5bms.com:~/
   ```
2. Run the setup script:
   ```
   ssh -t ke5bms@query.ke5bms.com "sudo bash ~/deploy/setup-server.sh && rm -rf ~/deploy"
   ```
   (Use double quotes as shown: they work in Windows Command Prompt, PowerShell, and Mac/Linux shells.)
   It creates the `deploy` user, installs the deploy script and its sudoers rule, and prints two values.
3. Add them as secrets at **GitHub → dstarquery → Settings → Secrets and variables → Actions →
   New repository secret**:
   - `DEPLOY_SSH_KEY`: the whole private key, including the `BEGIN`/`END` lines
   - `DEPLOY_KNOWN_HOSTS`: the one line starting with `query.ke5bms.com ssh-ed25519`

   The key is shown only once and isn't kept on the server. Clear your terminal afterwards.
4. Test it: **Actions → Check and deploy → Run workflow** (branch `main`). The log should end with
   `OK: <release> is live`. The site's files are unchanged at this point, so visitors see no difference.

## Everyday use

| To… | Do this |
|---|---|
| Change the website | Edit `server/public_html/`, push to `main` (or merge a PR). It's live about a minute later. |
| Change nginx, cron, dbrestore, pg_hba | Push the change. The deploy log lists the files that differ. Then on the server: `sudo /usr/local/sbin/dstarquery-deploy --apply-system`. It shows the diff and asks before changing anything, tests the nginx config before reloading (and undoes nginx changes that fail the test), and saves the old versions in `/var/lib/dstarquery/backups/`. |
| Undo a bad change | Preferred: `git revert` the commit and push. Quick: `sudo /usr/local/sbin/dstarquery-deploy --status`, then `sudo /usr/local/sbin/dstarquery-deploy --rollback <release>` (web files only). |
| See what's live | `sudo /usr/local/sbin/dstarquery-deploy --status` |
| Replace the GitHub key | `sudo bash deploy/setup-server.sh --new-key`, then update the `DEPLOY_SSH_KEY` secret. |
| Turn deploys off | Delete the `DEPLOY_SSH_KEY` secret (deploys are skipped with a warning), or empty `/home/deploy/.ssh/authorized_keys`. |

The last 10 releases are kept in `/var/lib/dstarquery/releases/`.

## HTTPS (Let's Encrypt)

nginx serves the site on HTTPS only. Port 80 answers Let's Encrypt challenges and redirects everything else
to `https://query.ke5bms.com` (keeping the path and query). The config also sends HSTS (browsers stick to
HTTPS for a year), hides dotfiles such as `.git` and `.env`, and stops advertising the nginx and PHP versions.

One-time setup, done in an SSH session on the server (plain `ssh ke5bms@query.ke5bms.com`). Type these one
line at a time; the first gives you a root shell, which the release folder needs:

```
sudo -i
bash /var/lib/dstarquery/releases/$(cat /var/lib/dstarquery/current)/deploy/setup-https.sh
/usr/local/sbin/dstarquery-deploy --apply-system
exit
```

(`sudo` only searches /usr/sbin, /usr/bin, /sbin and /bin on CentOS, so outside a root shell use the full
path: `sudo /usr/local/sbin/dstarquery-deploy ...`.)

The first command runs `deploy/setup-https.sh` from the release GitHub last deployed. It installs certbot
(EPEL), opens port 443, gets the certificate through the web root, turns on automatic renewal (with an
nginx reload after each renewal), and does a renewal dry run. certbot asks for an e-mail address and for
you to accept the Let's Encrypt terms. The second command shows the nginx change, tests it, reloads
nginx, and checks the site over HTTPS. If the check fails, it puts the old config back.

Renewal: `systemctl list-timers certbot-renew.timer`. Test with `sudo certbot renew --dry-run`.

## Feed restores and database access

`dbrestore` (root's cron, :15 and :45) loads a gateway dump only when a sender has flagged a new one. It
refuses dumps that are unreadable or have fewer than 1,000 terminal records, so a broken gateway can't wipe
the site. It restores as the `postgres` user and re-grants the website's read access. It updates the site's
timestamp only after the restored data checks out. See what it did with `journalctl -t dbrestore`.

Only two database logins exist, both by Linux identity over the local socket (`pg_hba.conf`): `postgres`
(dbrestore, and admins via `sudo -u postgres psql`) and `apache` (the website). Everything else, including
any network connection, is rejected. When `--apply-system` changes `pg_hba.conf`, it checks both logins
afterwards and puts the old file back if either fails.

The website reads the database as the role `apache`, the same name as the OS user php-fpm runs as, so peer
authentication needs no password. That role can read `sync_mng`, `sync_rip` and `sync_gip` only: not the
gateway's user table, and it can't write anything. Set it up once (safe to re-run) in a root shell:

```
runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 -d dstar_global < /var/lib/dstarquery/releases/$(cat /var/lib/dstarquery/current)/server/postgres/web-role.sql
```
