#!/bin/bash
# server-cleanup.sh - remove leftovers on the query server (December 2026 cleanup).
#
# Run as root from the current release (one short line at a time):
#   sudo -i
#   cd /var/lib/dstarquery/releases/$(cat /var/lib/dstarquery/current)
#   bash deploy/server-cleanup.sh
#
# Each step checks first and asks before changing anything; safe to run again.
#   1. confirm database logins work after the pg_hba lockdown (offer to undo if not)
#   2. close the firewall opening for Cockpit (web console; not running)
#   3. remove Cockpit packages
#   4. remove the unused snap copy of certbot, and snapd itself if nothing else uses it
#   5. remove the Apache web server (nginx serves the site)

set -uo pipefail
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin

SITE_HOST=query.ke5bms.com
PG_HBA=/var/lib/pgsql/data/pg_hba.conf
BACKUPS=/var/lib/dstarquery/backups

say()  { printf '\n==> %s\n' "$*"; }
ok()   { printf '    ok: %s\n' "$*"; }
skip() { printf '    skip: %s\n' "$*"; }
ask()  { local a; read -r -p "    $* [y/N] " a; [[ "$a" =~ ^[Yy]$ ]]; }
have() { command -v "$1" >/dev/null 2>&1; }

[ "$(id -u)" -eq 0 ] || { echo "run as root (sudo -i first)"; exit 1; }
[ -t 0 ] || { echo "run this interactively"; exit 1; }

# ---------------------------------------------------------------------------
say "1. Database logins after the pg_hba lockdown"
pg_ok=0; web_ok=0
runuser -u postgres -- psql -X -At -d dstar_global -c 'SELECT 1' >/dev/null 2>&1 && pg_ok=1
[ "$(curl -fsS --noproxy '*' --max-time 15 --resolve "$SITE_HOST:443:127.0.0.1" "https://$SITE_HOST/health.php" 2>/dev/null)" = OK ] && web_ok=1
[ "$pg_ok" = 1 ] && ok "postgres can log in (dstarquery-import, admins)" || echo "    PROBLEM: postgres cannot log in"
[ "$web_ok" = 1 ] && ok "the website can read the database (health.php = OK)" || echo "    PROBLEM: health.php is not OK"
if grep -qE '^[^#]*\btrust\b' "$PG_HBA"; then
  echo "    note: $PG_HBA still contains 'trust'. Run: /usr/local/sbin/dstarquery-deploy --apply-system"
else
  ok "no 'trust' rules left in pg_hba.conf"
fi
if [ "$pg_ok" = 0 ] || [ "$web_ok" = 0 ]; then
  last=$(find "$BACKUPS" -path "*$PG_HBA" 2>/dev/null | sort | tail -n1)
  if [ -n "$last" ] && ask "Put back the previous pg_hba.conf ($last) and reload PostgreSQL?"; then
    cp "$last" "$PG_HBA" && chown postgres:postgres "$PG_HBA" && chmod 600 "$PG_HBA" &&
      { command -v restorecon >/dev/null && restorecon "$PG_HBA"; systemctl reload postgresql; } &&
      ok "restored; send the output above to Claude"
  fi
  echo "    Stopping here so nothing else changes while the database needs attention."
  exit 1
fi

# ---------------------------------------------------------------------------
say "2. Firewall: Cockpit web console port"
if have firewall-cmd && firewall-cmd -q --query-service=cockpit 2>/dev/null; then
  if ask "Close the Cockpit opening (port 9090) in the firewall?"; then
    firewall-cmd -q --permanent --remove-service=cockpit && firewall-cmd -q --reload && ok "closed"
  fi
else
  skip "already closed"
fi
have firewall-cmd && echo "    firewall now allows: $(firewall-cmd --list-services) $(firewall-cmd --list-ports)"

# ---------------------------------------------------------------------------
say "3. Cockpit packages"
if rpm -q cockpit-ws >/dev/null 2>&1 || rpm -q cockpit-bridge >/dev/null 2>&1; then
  if systemctl is-active -q cockpit.socket || systemctl is-active -q cockpit.service; then
    skip "Cockpit is running; leaving it installed"
  else
    echo "    Cockpit is installed but not running. dnf will list what it removes and ask to confirm."
    mapfile -t cockpit_pkgs < <(rpm -qa --qf '%{NAME}\n' 'cockpit*' | sort -u)
    dnf remove "${cockpit_pkgs[@]}" || true
  fi
else
  skip "not installed"
fi

# ---------------------------------------------------------------------------
say "4. Snap copy of certbot (HTTPS uses the EPEL certbot)"
if have snap; then
  if [ ! -x /usr/bin/certbot ] || ! systemctl is-enabled -q certbot-renew.timer; then
    skip "EPEL certbot or its renewal timer is missing; not touching the snap copy"
  else
    snaps=$(snap list 2>/dev/null | awk 'NR>1 {print $1}' | tr '\n' ' ')
    echo "    installed snaps: ${snaps:-none}"
    if snap list certbot >/dev/null 2>&1 && ask "Remove the snap copy of certbot?"; then
      snap remove certbot && ok "removed"
    fi
    others=$(snap list 2>/dev/null | awk 'NR>1 && $1 !~ /^(core[0-9]*|snapd|bare)$/ {print $1}' | tr '\n' ' ')
    if [ -z "$others" ]; then
      echo "    Nothing else uses snap. Removing snapd frees about 600 MB of disk and the snapd service's memory."
      echo "    dnf will list what it removes and ask to confirm."
      dnf remove snapd snapd-selinux || true
    else
      skip "other snaps are installed ($others); keeping snapd"
    fi
  fi
else
  skip "snapd is not installed"
fi

# ---------------------------------------------------------------------------
say "5. Apache web server (unused; nginx serves the site)"
if rpm -q httpd >/dev/null 2>&1; then
  if systemctl is-active -q httpd; then
    skip "httpd is running; leaving it alone"
  else
    mapfile -t apache_pkgs < <(rpm -q --qf '%{NAME}\n' httpd httpd-core mod_lua mod_http2 2>/dev/null | grep -v 'not installed')
    plan=$(dnf -q --assumeno remove "${apache_pkgs[@]}" 2>&1 || true)
    if grep -qE '^\s*(php|nginx)' <<<"$plan"; then
      skip "removing Apache would also remove PHP or nginx; leaving it installed"
    else
      echo "    dnf will list what it removes and ask to confirm. (php-fpm keeps the small httpd-filesystem package.)"
      dnf remove "${apache_pkgs[@]}" || true
    fi
  fi
else
  skip "not installed"
fi

# ---------------------------------------------------------------------------
say "Final check"
if [ "$(curl -fsS --noproxy '*' --max-time 15 --resolve "$SITE_HOST:443:127.0.0.1" "https://$SITE_HOST/health.php" 2>/dev/null)" = OK ]; then
  ok "site and database are healthy"
else
  echo "    PROBLEM: health.php is not OK; send this output to Claude"
fi
for s in nginx php-fpm postgresql crond sshd firewalld; do
  printf '    %-10s %s\n' "$s" "$(systemctl is-active "$s" 2>/dev/null)"
done
df -h / | awk 'NR==2 {print "    disk: " $3 " used, " $4 " free"}'
