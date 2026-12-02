#!/bin/bash
# setup-server.sh - one-time setup so GitHub Actions can deploy to this server.
#
# Run on the query server from a copy of this repo's deploy/ folder:
#   sudo bash deploy/setup-server.sh            first-time setup
#   sudo bash deploy/setup-server.sh --new-key  replace the GitHub deploy key
#
# It creates a locked "deploy" user whose SSH key can only run
# /usr/local/sbin/dstarquery-deploy (no shell, no arguments, no forwarding), installs
# that script and its sudoers rule, then prints the two values to add as GitHub secrets.
# Safe to run again: existing pieces are updated in place, and the key is only
# replaced with --new-key.

set -euo pipefail
umask 077
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin

HERE=$(cd "$(dirname "$0")" && pwd)
SITE_HOST=query.ke5bms.com
DEPLOY_USER=deploy
DEPLOY_HOME=/home/$DEPLOY_USER
NEW_KEY=0
[ "${1:-}" = --new-key ] && NEW_KEY=1

say() { printf '\n==> %s\n' "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "run with sudo"
for f in dstarquery-deploy sudoers-dstarquery-deploy; do
  [ -f "$HERE/$f" ] || die "missing $HERE/$f (run this from a copy of the repo's deploy/ folder)"
done

say "Installing rsync and curl if needed"
for p in rsync curl; do command -v "$p" >/dev/null || dnf -y -q install "$p"; done

say "Creating the '$DEPLOY_USER' user"
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
  useradd --system --create-home --home-dir "$DEPLOY_HOME" --shell /bin/bash \
          --comment "GitHub Actions deploys for dstarquery" "$DEPLOY_USER"
fi
# No password logins, ever: "*" can never match a password. (Not "locked" with passwd -l,
# because sshd refuses key logins for locked accounts when UsePAM is off.)
usermod -p '*' "$DEPLOY_USER"

say "Installing /usr/local/sbin/dstarquery-deploy and its sudoers rule"
install -o root -g root -m 700 "$HERE/dstarquery-deploy" /usr/local/sbin/dstarquery-deploy
visudo -cf "$HERE/sudoers-dstarquery-deploy" >/dev/null || die "sudoers file failed validation"
install -o root -g root -m 440 "$HERE/sudoers-dstarquery-deploy" /etc/sudoers.d/dstarquery-deploy
install -d -o root -g root -m 700 /var/lib/dstarquery /var/lib/dstarquery/releases
command -v restorecon >/dev/null && restorecon /usr/local/sbin/dstarquery-deploy /etc/sudoers.d/dstarquery-deploy

say "Making sure logs are rotated (logrotate's nightly timer)"
# Some installs ship with it off; then nginx's and PHP's logs grow without limit.
systemctl enable --now logrotate.timer 2>/dev/null || echo "    logrotate.timer not found; check how this system rotates logs"

AUTH="$DEPLOY_HOME/.ssh/authorized_keys"
if [ -s "$AUTH" ] && [ "$NEW_KEY" = 0 ]; then
  say "Deploy key already exists; leaving it alone (use --new-key to replace it)"
  exit 0
fi

say "Creating the GitHub deploy key"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
ssh-keygen -q -t ed25519 -N '' -C "github-actions@dstarquery" -f "$TMP/key"
install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" -m 700 "$DEPLOY_HOME/.ssh"
printf 'restrict,command="sudo -n /usr/local/sbin/dstarquery-deploy" %s\n' "$(cat "$TMP/key.pub")" > "$AUTH"
chown "$DEPLOY_USER:$DEPLOY_USER" "$AUTH"; chmod 600 "$AUTH"
command -v restorecon >/dev/null && restorecon -R "$DEPLOY_HOME/.ssh"

HOSTKEY=$(cut -d' ' -f1,2 /etc/ssh/ssh_host_ed25519_key.pub)

cat <<EOF

==> Done. Add these two secrets on GitHub:
    https://github.com/teslar0ssa/dstarquery/settings/secrets/actions  ->  "New repository secret"

--- Secret name: DEPLOY_SSH_KEY   (copy everything between the lines, including BEGIN/END) ---
$(cat "$TMP/key")
--- end DEPLOY_SSH_KEY ---

--- Secret name: DEPLOY_KNOWN_HOSTS   (one line) ---
$SITE_HOST $HOSTKEY
--- end DEPLOY_KNOWN_HOSTS ---

The private key above is not stored on this server; this is the only time it is shown.
If you lose it, run:  sudo bash deploy/setup-server.sh --new-key
EOF
