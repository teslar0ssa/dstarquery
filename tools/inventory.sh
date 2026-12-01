#!/usr/bin/env bash
# inventory.sh - READ-ONLY snapshot of how a D*STAR query server or sending gateway is set up.
#
# Run on the server as root:   sudo bash inventory.sh
# Result:                      /tmp/dstar-inventory-<host>-<timestamp>.tar.gz
#
# It changes nothing on the system. It copies configs, cron jobs, the scripts
# they call, the web code, and the PostgreSQL *schema* (no table data) into
# a temporary folder, masks anything that looks like a password, and
# tars it up. Before sharing the tarball, read secrets_redacted.txt and WARNINGS.txt.
#
# Mask passwords in an inventory folder that already exists, then re-create its tarball:
#   sudo bash inventory.sh --redact-only /tmp/dstar-inventory-<host>-<timestamp>

set -u
umask 077
export LC_ALL=C

have() { command -v "$1" >/dev/null 2>&1; }

# Secret patterns (GNU grep/sed extended regex; no perl needed)
#   key=value style:  password=..., $dbpass = "...", PGPASSWORD=..., api_key: ...
RE_KV="((pass(word|wd)?|pwd|secret|api[_-]?key|token|PGPASSWORD)[A-Za-z0-9_]*[\"']?[[:space:]]*(=>|=|:)[[:space:]]*[\"']?)[^\"'[:space:];,)<]+"
#   URL style:        postgresql://user:password@host
RE_URL="(://[^:/[:space:]\"'@]+:)[^@[:space:]\"']+@"
#   PHP constants:    define('DB_PASS', '...')
RE_DEF="(define\([[:space:]]*[\"'][A-Za-z0-9_]*(pass|pwd|secret|key|token)[A-Za-z0-9_]*[\"'][[:space:]]*,[[:space:]]*[\"'])[^\"']*"

redact_dir() {  # $1 = inventory folder. Masks in place; lists file:line in secrets_redacted.txt
  local dir="$1" f
  : > "$dir/secrets_redacted.txt"
  grep -rlIiE "$RE_KV|$RE_URL|$RE_DEF" "$dir" 2>/dev/null | grep -v '/secrets_redacted.txt$' | while read -r f; do
    grep -nIiE "$RE_KV|$RE_URL|$RE_DEF" "$f" | cut -d: -f1 | sed "s|^|${f#"$dir"/}:line |" >> "$dir/secrets_redacted.txt"
    sed -E -i -e "s#$RE_DEF#\\1REDACTED#gI" -e "s#$RE_KV#\\1REDACTED#gI" -e "s#$RE_URL#\\1REDACTED@#g" "$f"
  done
}

finish_tarball() {  # tar up $OUT next to it, readable only by the person who ran sudo
  tar -C "$(dirname "$OUT")" -czf "${OUT}.tar.gz" "$(basename "$OUT")"
  chmod 600 "${OUT}.tar.gz"
  [ -n "${SUDO_USER:-}" ] && chown "$SUDO_USER" "${OUT}.tar.gz"
  echo
  echo "Done: ${OUT}.tar.gz ($(du -h "${OUT}.tar.gz" | cut -f1))"
  echo "Masked $(wc -l < "$OUT/secrets_redacted.txt") line(s): see $OUT/secrets_redacted.txt and WARNINGS.txt before sharing."
}

if [ "${1:-}" = "--redact-only" ]; then
  OUT="${2:-}"; OUT="${OUT%/}"
  [ -d "$OUT" ] || { echo "usage: sudo bash $0 --redact-only /tmp/dstar-inventory-<host>-<timestamp>" >&2; exit 1; }
  redact_dir "$OUT"
  echo "Redaction applied afterwards with --redact-only on $(date)" >> "$OUT/WARNINGS.txt"
  finish_tarball
  exit 0
fi

TS=$(date +%Y%m%d-%H%M%S)
HOST=$(hostname -s 2>/dev/null || hostname)
NAME="dstar-inventory-${HOST}-${TS}"
OUT="/tmp/${NAME}"
MAX_FILE_SIZE="5M"          # skip copying files bigger than this
mkdir -p "$OUT"/{system,cron,web,code,db,logs}
cd /tmp || exit 1

warn() { echo "$*" | tee -a "$OUT/WARNINGS.txt" >&2; }
# run "<outfile>" <command...>  -> capture stdout+stderr, never abort
run() { local f="$1"; shift; { echo "\$ $*"; "$@"; } >>"$f" 2>&1; echo >>"$f"; }

[ "$(id -u)" -eq 0 ] || warn "Not running as root: other users' crontabs, some configs and the DB will be missed."

echo "Collecting into $OUT ..."

# ---------------------------------------------------------------- system ----
S="$OUT/system"
run "$S/os.txt" uname -a
for f in /etc/os-release /etc/redhat-release /etc/debian_version /etc/lsb-release; do
  [ -r "$f" ] && run "$S/os.txt" cat "$f"
done
run "$S/os.txt" uptime
have timedatectl && run "$S/os.txt" timedatectl
run "$S/resources.txt" df -h
run "$S/resources.txt" free -m
have nproc && run "$S/resources.txt" nproc
run "$S/processes.txt" ps auxfww

if have dpkg; then run "$S/packages.txt" dpkg -l
elif have rpm; then run "$S/packages.txt" rpm -qa --last; fi
have dnf && run "$S/packages.txt" dnf -q repolist   # shows PGDG / Remi / EPEL repos

# SELinux (CentOS/RHEL): decides whether nginx may read /home/query/public_html
if have getenforce; then
  run "$S/selinux.txt" getenforce
  have getsebool && run "$S/selinux.txt" sh -c 'getsebool -a | grep -E "httpd|postgres|ssh"'
  have semanage  && run "$S/selinux.txt" semanage fcontext -l -C
  for d in /home/query /home/query/public_html /backup; do
    [ -e "$d" ] && run "$S/selinux.txt" ls -ldZ "$d"
  done
fi

# SSH: how the sending servers get their data in (forced commands, allowed users)
mkdir -p "$S/ssh"
cp -r /etc/ssh/sshd_config /etc/ssh/sshd_config.d "$S/ssh/" 2>/dev/null
for f in /root/.ssh/authorized_keys /home/*/.ssh/authorized_keys; do
  [ -r "$f" ] || continue
  echo "### $f"
  # keep options (command=, from=), key type and comment; hide the key itself
  sed -E 's/((ssh|ecdsa|sk)-[A-Za-z0-9@.-]+) [A-Za-z0-9+\/=]+/\1 <key-hidden>/' "$f"
  echo
done > "$S/ssh/authorized_keys_summary.txt"

if have systemctl; then
  run "$S/services.txt" systemctl list-units --type=service --all --no-pager
  run "$S/services.txt" systemctl list-unit-files --state=enabled --no-pager
  run "$S/services.txt" systemctl list-timers --all --no-pager
else
  have service   && run "$S/services.txt" service --status-all
  have chkconfig && run "$S/services.txt" chkconfig --list
fi

# Network: listening ports AND established connections (shows where the sync feed connects)
if have ss; then
  run "$S/network.txt" ss -tulpn
  run "$S/network.txt" ss -tnp state established
elif have netstat; then
  run "$S/network.txt" netstat -tulpn
  run "$S/network.txt" netstat -tnp
fi
have ip && run "$S/network.txt" ip -br addr
run "$S/network.txt" cat /etc/hosts
have iptables-save && run "$S/firewall.txt" iptables-save
have ufw           && run "$S/firewall.txt" ufw status verbose
have firewall-cmd  && run "$S/firewall.txt" firewall-cmd --list-all

# Accounts that can log in (no password hashes)
awk -F: '$7 !~ /(nologin|false|sync|halt|shutdown)$/ {print $1":"$3":"$6":"$7}' /etc/passwd > "$S/login_users.txt"
[ -d /etc/letsencrypt/live ] && ls -l /etc/letsencrypt/live > "$S/letsencrypt.txt" 2>&1

# ------------------------------------------------------------------ cron ----
C="$OUT/cron"
ALLCRON="$C/ALL_CRON.txt"
for f in /etc/crontab /etc/anacrontab; do [ -r "$f" ] && run "$ALLCRON" cat "$f"; done
for d in /etc/cron.d /etc/cron.hourly /etc/cron.daily /etc/cron.weekly /etc/cron.monthly; do
  [ -d "$d" ] || continue
  run "$ALLCRON" ls -la "$d"
  for f in "$d"/*; do [ -f "$f" ] && run "$ALLCRON" cat "$f"; done
done
cut -d: -f1 /etc/passwd | while read -r u; do
  out=$(crontab -l -u "$u" 2>/dev/null) || continue
  [ -n "$out" ] && { echo "### crontab for user: $u"; echo "$out"; echo; } >> "$ALLCRON"
done

# Every absolute path mentioned in cron -> copy scripts, tail logs, remember dirs
grep -oE '/[A-Za-z0-9._/~+-]+' "$ALLCRON" | sort -u > "$C/paths_mentioned.txt"
CODE_DIRS_FILE="$OUT/.code_dirs"; : > "$CODE_DIRS_FILE"
while read -r p; do
  case "$p" in /bin/*|/sbin/*|/usr/bin/*|/usr/sbin/*|/lib*|/usr/lib*|/dev/*|/proc/*|/etc/cron*) continue;; esac
  if [ -f "$p" ]; then
    case "$p" in
      *.log|*/log/*) mkdir -p "$OUT/logs/cron-referenced"
                     tail -n 200 "$p" > "$OUT/logs/cron-referenced/$(echo "$p" | tr / _)" 2>&1 ;;
      *) dirname "$p" >> "$CODE_DIRS_FILE" ;;
    esac
  fi
done < "$C/paths_mentioned.txt"

# Known locations: query server (web root, restore folder) and gateways (sender scripts).
# Only these are copied; ICOM's own software and configs are listed, never copied.
for d in /home/query /backup /dstar/tools; do [ -d "$d" ] && echo "$d" >> "$CODE_DIRS_FILE"; done
for d in /backup /home/query /dstar/tools; do
  [ -d "$d" ] && run "$OUT/code/known_dirs_listing.txt" ls -laR "$d"
done
for d in /dstar /opt/products /opt/icom; do
  [ -d "$d" ] && run "$OUT/code/gateway_software_tree.txt" find "$d" -maxdepth 3 -printf '%M %u %8s %TY-%Tm-%Td %p\n'
done

# -------------------------------------------------------------- web tier ----
W="$OUT/web"
CONF_DIRS=""
for d in /etc/apache2 /etc/httpd /etc/nginx /etc/lighttpd /etc/php /etc/php5 /etc/php.d /etc/php-fpm.d; do
  [ -d "$d" ] && CONF_DIRS="$CONF_DIRS $d"
done
for f in /etc/php.ini /etc/php-fpm.conf; do [ -f "$f" ] && CONF_DIRS="$CONF_DIRS $f"; done
have php-fpm && run "$W/php.txt" php-fpm -v
have namei   && [ -d /home/query/public_html ] && run "$W/docroot_permissions.txt" namei -l /home/query/public_html
# shellcheck disable=SC2046,SC2086
[ -n "$CONF_DIRS" ] && tar -C / -cf - $(echo $CONF_DIRS | sed 's|^/||; s| /| |g') 2>/dev/null | tar -C "$W" -xf - 2>/dev/null

have apache2ctl && { run "$W/apache_vhosts.txt" apache2ctl -S; run "$W/apache_modules.txt" apache2ctl -M; run "$W/apache_version.txt" apache2ctl -v; }
have httpd      && { run "$W/apache_vhosts.txt" httpd -S;      run "$W/apache_modules.txt" httpd -M;      run "$W/apache_version.txt" httpd -v; }
have nginx      && { run "$W/nginx_full_config.txt" nginx -T;  run "$W/nginx_version.txt" nginx -v; }
have php        && { run "$W/php.txt" php -v; run "$W/php.txt" php -m; run "$W/php.txt" php --ini; }
have perl       && run "$W/perl.txt" perl -v
have python     && run "$W/python.txt" python --version
have python3    && run "$W/python.txt" python3 --version

# Document roots, CGI dirs and aliases from the web server config
{
  grep -rhiE '^\s*(DocumentRoot|ScriptAlias|Alias)\s' /etc/apache2 /etc/httpd 2>/dev/null \
    | awk '{print $NF}' | tr -d '"'
  grep -rhiE '^\s*root\s' /etc/nginx 2>/dev/null | awk '{print $2}' | tr -d '";'
  [ -d /var/www ] && echo /var/www
  [ -d /srv ] && echo /srv
} | while read -r d; do [ -e "$d" ] && echo "${d%/}"; done >> "$CODE_DIRS_FILE"

# --------------------------------------------------------- find app code ----
# Anything with D-STAR-ish names in the usual places
find /home /root /opt /usr/local /srv /var/www /dstar /backup -xdev \
  \( -iname '*dstar*' -o -iname '*dsgw*' -o -iname '*sync*' -o -iname '*pcname*' -o -iname '*query*' -o -iname '*callook*' \) \
  -not -path '*/node_modules/*' -not -path '*/.cache/*' 2>/dev/null | head -n 500 > "$OUT/code/name_matches.txt"

# Overview of home dirs and /opt, /usr/local (names only, 3 levels)
for d in /home /root /opt /usr/local/bin /usr/local/sbin /usr/local/lib /srv; do
  [ -d "$d" ] && find "$d" -maxdepth 3 -not -path '*/.cache*' -printf '%M %u %8s %TY-%Tm-%Td %p\n' 2>/dev/null
done > "$OUT/code/tree_overview.txt"

# Copy each code dir (dedup, skip system dirs, skip big files and keys)
sort -u "$CODE_DIRS_FILE" | while read -r d; do
  case "$d" in /|/etc|/usr|/usr/bin|/usr/sbin|/bin|/sbin|/var|/tmp|/home|/root) continue;; esac
  # Gateways: never copy ICOM's software/config folders (may hold trust-server credentials).
  case "$d" in /dstar/tools|/dstar/tools/*) ;; /dstar|/dstar/*|/opt/products*|/opt/icom*) continue;; esac
  [ -d "$d" ] || continue
  echo "$d" >> "$OUT/code/COPIED_DIRS.txt"
  find "$d" -xdev -type f -size -"$MAX_FILE_SIZE" \
    ! -name '*.log' ! -name '*.log.*' ! -name '*.gz' ! -name '*.pem' ! -name '*.key' \
    ! -name '*.dump' ! -name '*.tar' ! -name '*.tar.*' ! -name '*.tgz' ! -name '*.bz2' \
    ! -name '*.xz' ! -name '*.zip' ! -name '*.7z' ! -name '*.bak' \
    ! -name 'id_*' ! -name '.pgpass' ! -name '.bash_history' ! -name '.psql_history' \
    ! -path '*/.ssh/*' ! -path '*/.git/objects/*' -print0 2>/dev/null \
    | tar --null -T - -cf - 2>/dev/null | tar -C "$OUT/code" -xf - 2>/dev/null
  find "$d" -xdev -type f -size +"$MAX_FILE_SIZE" -printf '%s\t%p\n' 2>/dev/null >> "$OUT/code/SKIPPED_LARGE_FILES.txt"
  find "$d" -xdev -type f -printf '%TY-%Tm-%Td %TH:%TM\t%s\t%p\n' 2>/dev/null | sort -r >> "$OUT/code/file_list_by_mtime.txt"
  find "$d" -maxdepth 3 -name .git -type d 2>/dev/null >> "$OUT/code/existing_git_repos.txt"
done

# Never ship database contents: drop any copied file that is a pg_dump with data
find "$OUT/code" -type f 2>/dev/null | while read -r f; do
  if head -c 5 "$f" 2>/dev/null | grep -q '^PGDMP' \
     || { grep -qs 'PostgreSQL database dump' "$f" && grep -qs 'FROM stdin;' "$f"; }; then
    echo "${f#"$OUT"/code} ($(wc -c < "$f") bytes)" >> "$OUT/code/SKIPPED_DATA_DUMPS.txt"
    rm -f "$f"
  fi
done

# ------------------------------------------------------------ PostgreSQL ----
D="$OUT/db"
as_pg() { if have sudo; then sudo -u postgres "$@"; else su postgres -s /bin/sh -c "$(printf '%q ' "$@")"; fi; }
# PGDG installs live in /usr/pgsql-NN/bin, which sudo's PATH won't include -> use full paths
for b in /usr/pgsql-*/bin; do [ -x "$b/psql" ] && PATH="$b:$PATH"; done
PSQL=$(command -v psql 2>/dev/null); PGDUMP=$(command -v pg_dump 2>/dev/null)
if [ -n "$PSQL" ]; then
  run "$D/server.txt" as_pg "$PSQL" -X -Atc 'select version()'
  run "$D/server.txt" as_pg "$PSQL" -X -l
  run "$D/server.txt" as_pg "$PSQL" -X -c '\du'
  run "$D/activity.txt" as_pg "$PSQL" -X -c 'select * from pg_stat_activity'
  for setting in config_file hba_file; do
    f=$(as_pg "$PSQL" -X -Atc "show $setting" 2>/dev/null)
    [ -n "$f" ] && [ -r "$f" ] && cp "$f" "$D/$(basename "$f")"
  done
  as_pg "$PSQL" -X -Atc "select datname from pg_database where not datistemplate and datname <> 'postgres'" 2>/dev/null \
  | while read -r db; do
      [ -n "$db" ] || continue
      as_pg "$PGDUMP" -s "$db" > "$D/${db}.schema.sql" 2> "$D/${db}.schema.err"
      run "$D/${db}.tables.txt" as_pg "$PSQL" -X -d "$db" -c \
        "select schemaname, relname, n_live_tup as approx_rows,
                pg_size_pretty(pg_total_relation_size(relid)) as total_size,
                last_autovacuum, last_autoanalyze
           from pg_stat_user_tables order by pg_total_relation_size(relid) desc"
    done
else
  warn "psql not found - PostgreSQL may live elsewhere or under a non-standard path."
fi
have mysql && run "$D/other_databases.txt" mysql --version

# ------------------------------------------------------------------ logs ----
L="$OUT/logs"
ls -la /var/log > "$L/var_log_listing.txt" 2>&1
for f in /var/log/apache2/error.log /var/log/httpd/error_log /var/log/nginx/error.log; do
  [ -r "$f" ] && tail -n 300 "$f" > "$L/$(echo "$f" | tr / _)"
done
[ -r /var/log/cron ]   && tail -n 300 /var/log/cron > "$L/cron.log"
[ -r /var/log/syslog ] && grep -i cron /var/log/syslog | tail -n 300 > "$L/syslog_cron.log"
have journalctl && journalctl -u cron -u crond -n 300 --no-pager > "$L/journal_cron.log" 2>&1

# Files changed recently anywhere interesting (helps find what's actually live)
find /etc /var/www /home /root /opt /usr/local /srv -xdev -type f -mtime -30 \
  ! -path '*/.cache/*' -printf '%TY-%Tm-%Td %TH:%TM\t%p\n' 2>/dev/null | sort -r | head -n 1000 > "$OUT/system/recently_modified_30d.txt"

# ------------------------------------------------------------- redaction ----
redact_dir "$OUT"

# --------------------------------------------------------------- summary ----
{
  echo "# Inventory of $HOST - $TS"
  echo
  echo "OS:        $(grep -m1 PRETTY_NAME /etc/os-release 2>/dev/null | cut -d= -f2 || cat /etc/redhat-release 2>/dev/null)"
  echo "Kernel:    $(uname -r)"
  echo "Web:       $(have apache2ctl && echo apache2) $(have httpd && echo httpd) $(have nginx && echo nginx)"
  echo "PHP:       $(have php && php -r 'echo PHP_VERSION;' 2>/dev/null)"
  echo "PHP-FPM:   $(have php-fpm && php-fpm -v 2>/dev/null | head -n1)"
  echo "Postgres:  $([ -n "$PSQL" ] && as_pg "$PSQL" -X -Atc 'show server_version' 2>/dev/null)"
  echo "SELinux:   $(have getenforce && getenforce)"
  echo
  echo "/backup contents:"; ls -la /backup 2>/dev/null | sed 's/^/  /'
  echo
  echo "Code dirs copied:"; sed 's/^/  - /' "$OUT/code/COPIED_DIRS.txt" 2>/dev/null
  echo
  echo "Active cron lines:"; grep -vE '^\s*(#|$|\$|[A-Z_]+=)' "$ALLCRON" | grep -E '^[0-9*@]' | sed 's/^/  /'
} > "$OUT/SUMMARY.md"

rm -f "$CODE_DIRS_FILE"
finish_tarball
