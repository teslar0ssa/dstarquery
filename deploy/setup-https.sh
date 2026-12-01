#!/bin/bash
# setup-https.sh - one-time HTTPS setup for the query server (Let's Encrypt).
#
# Run on the server from a copy of this repo's deploy/ folder:
#   sudo bash deploy/setup-https.sh
#
# It installs certbot (EPEL), opens port 443, gets a certificate for the site
# using the web root (works with the current nginx config), and sets up automatic
# renewal that reloads nginx. Safe to run again.
#
# After it finishes, switch nginx to HTTPS with:
#   sudo /usr/local/sbin/dstarquery-deploy --apply-system

set -euo pipefail
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin

DOMAIN=query.ke5bms.com
WEBROOT=/home/query/public_html
CERTBOT=/usr/bin/certbot

say() { printf '\n==> %s\n' "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "run with sudo"
[ -d "$WEBROOT" ] || die "$WEBROOT not found"

say "Installing certbot from EPEL (if needed)"
[ -x "$CERTBOT" ] || dnf -y -q install certbot
"$CERTBOT" --version

say "Opening HTTPS (port 443) in the firewall"
if systemctl is-active -q firewalld; then
  firewall-cmd -q --permanent --add-service=https
  firewall-cmd -q --reload
  firewall-cmd --list-services
else
  echo "firewalld is not running; skipping"
fi

say "Reload nginx whenever a certificate is renewed"
install -d -m 755 /etc/letsencrypt/renewal-hooks/deploy
cat > /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh <<'EOF'
#!/bin/sh
# Installed by dstarquery deploy/setup-https.sh: pick up renewed certificates.
systemctl reload nginx
EOF
chmod 755 /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh

if [ -f "/etc/letsencrypt/live/$DOMAIN/fullchain.pem" ]; then
  say "Certificate for $DOMAIN already exists; not requesting a new one"
else
  say "Requesting a certificate for $DOMAIN"
  echo "certbot will ask for an e-mail address (for expiry warnings) and for you to accept"
  echo "the Let's Encrypt terms of service."
  "$CERTBOT" certonly --webroot -w "$WEBROOT" -d "$DOMAIN"
fi

say "Turning on automatic renewal (twice a day check)"
systemctl enable --now certbot-renew.timer
systemctl list-timers certbot-renew.timer --no-pager | head -n 3

say "Testing renewal (dry run against Let's Encrypt's staging server)"
"$CERTBOT" renew --dry-run --cert-name "$DOMAIN"

if command -v snap >/dev/null 2>&1 && snap list certbot >/dev/null 2>&1; then
  say "Note: an unused snap copy of certbot is also installed."
  echo "It holds no certificates. You can remove it with:  sudo snap remove certbot"
fi

cat <<EOF

==> Done. Certificate files:
    /etc/letsencrypt/live/$DOMAIN/fullchain.pem
    /etc/letsencrypt/live/$DOMAIN/privkey.pem

Next, switch nginx to HTTPS (it shows the change and asks first):
    sudo /usr/local/sbin/dstarquery-deploy --apply-system
EOF
