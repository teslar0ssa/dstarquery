#!/bin/bash
# setup-sender.sh - set up a D*STAR gateway to send its data to the query site.
#
# Run on the gateway from a copy of this repo's sender/ folder (one short line at a time):
#   sudo bash setup-sender.sh <gateway-name> [minutes]
#   e.g.  sudo bash setup-sender.sh wd5tr 15
#
# minutes: how often to send (5, 10, 15, 20, 30 or 60; default 15). Sends happen 5 minutes past
# each interval, just after the ICOM gateway's own sync (which runs at :00, :15, :30, :45).
#
# It installs /dstar/tools/dbbackup (keeping a copy of any older version, and replacing any old
# dbbackup line in root's crontab with its own schedule), writes
# /etc/dstarquery-sender.conf, creates this gateway's upload key, records the query server's
# host key, schedules the sends, and does a dry-run export. Then it prints the line to add to
# server/feed/senders.conf. Safe to run again (for example to change the interval).

set -euo pipefail
umask 077
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin

NAME=${1:-}
EVERY=${2:-15}
HERE=$(cd "$(dirname "$0")" && pwd)
QUERY_HOST=query.ke5bms.com
QUERY_PORT=22
CONF=/etc/dstarquery-sender.conf
KEY=/root/.ssh/dstarquery_feed
KNOWN_HOSTS=/root/.ssh/dstarquery_known_hosts
TARGET=/dstar/tools/dbbackup
CRON=/etc/cron.d/dstarquery-sender

say() { printf '\n==> %s\n' "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "run with sudo"
[[ "$NAME" =~ ^[a-z0-9]{2,16}$ ]] || die "usage: sudo bash setup-sender.sh <gateway-name, lower case> [minutes]"
case "$EVERY" in 5|10|15|20|30) MINUTES="5-59/$EVERY" ;; 60) MINUTES=5 ;; *) die "minutes must be 5, 10, 15, 20, 30 or 60" ;; esac
[ -f "$HERE/dbbackup" ] || die "dbbackup not found next to this script"
grep -q $'\r' "$HERE/dbbackup" && die "dbbackup has Windows line endings; copy it again from a fresh clone"

say "Settings: $CONF"
cat > "$CONF" <<EOF
# Settings for /dstar/tools/dbbackup (written by setup-sender.sh; safe to edit).
SENDER=$NAME
QUERY_HOST=$QUERY_HOST
QUERY_PORT=$QUERY_PORT
KEY=$KEY
KNOWN_HOSTS=$KNOWN_HOSTS
DB=dstar_global
DB_USER=dstar
EOF
chmod 600 "$CONF"; cat "$CONF" | sed 's/^/    /'

say "Installing $TARGET"
install -d -m 755 "$(dirname "$TARGET")"
if [ -f "$TARGET" ] && ! cmp -s "$HERE/dbbackup" "$TARGET"; then
  cp -p "$TARGET" "$TARGET.before-v2-$(date +%Y%m%d)"
  echo "    kept the previous version as $TARGET.before-v2-$(date +%Y%m%d)"
fi
install -m 700 -o root -g root "$HERE/dbbackup" "$TARGET"

say "Upload key: $KEY"
install -d -m 700 /root/.ssh
if [ -f "$KEY" ]; then
  echo "    already exists; keeping it"
else
  ssh-keygen -q -t ed25519 -N '' -C "root@$NAME-dstarquery-feed" -f "$KEY"
  echo "    created"
fi

say "Query server's host key"
if [ -s "$KNOWN_HOSTS" ]; then
  echo "    already recorded"
else
  ssh-keyscan -T 15 -p "$QUERY_PORT" -t ed25519 "$QUERY_HOST" 2>/dev/null > "$KNOWN_HOSTS" || true
  [ -s "$KNOWN_HOSTS" ] || die "could not reach $QUERY_HOST:$QUERY_PORT to read its host key"
fi
chmod 600 "$KNOWN_HOSTS"
echo "    fingerprint: $(ssh-keygen -lf "$KNOWN_HOSTS" | awk '{print $2}')"
echo "    Compare with the query server's own:  ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub"
echo "    If they differ, stop and delete $KNOWN_HOSTS."

# Older setups (KF5BSZ's original script) ran dbbackup from root's crontab; the new schedule replaces that.
if old=$(crontab -l -u root 2>/dev/null) && grep -qE '^[^#]*dbbackup' <<<"$old"; then
  say "Removing the old dbbackup schedule from root's crontab"
  backup="/root/crontab.before-dstarquery-$(date +%Y%m%d-%H%M%S)"
  printf '%s\n' "$old" > "$backup"
  grep -E '^[^#]*dbbackup' <<<"$old" | sed 's/^/    removed: /'
  grep -vE '^[^#]*dbbackup' <<<"$old" | crontab -u root -
  echo "    previous crontab saved as $backup"
fi

say "Schedule: every $EVERY minutes ($CRON)"
cat > "$CRON" <<EOF
# Send this gateway's data to $QUERY_HOST (installed by setup-sender.sh).
# Logs: journalctl -t dstarquery-sender
$MINUTES * * * * root $TARGET >/dev/null 2>&1
EOF
chmod 644 "$CRON"
echo "    $MINUTES * * * *"

say "Dry run (export only, nothing sent)"
"$TARGET" --dry-run

cat <<EOF

==> Done. Last step: register this gateway on the query server.
    Add this line to /etc/dstarquery/feed-senders.conf ON THE QUERY SERVER (not in the repo),
    replacing <home-hostname> with the hostname or IP your uploads come from, then run
    sudo /usr/local/sbin/dstarquery-feed-accounts there:

$NAME  <home-hostname>  $(cat "$KEY.pub")

    Until it's registered and applied, the scheduled sends fail harmlessly (journalctl -t dstarquery-sender).
EOF
