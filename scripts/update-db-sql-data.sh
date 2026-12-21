#!/usr/bin/env bash
# Refresh docs/db_sql-data.sql from the database named in .env.
# Cron runs this weekly. Each run also keeps a dated copy under docs/backups/
# and deletes copies that are 10 weeks old or older.
set -euo pipefail

export TZ=America/Los_Angeles
export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"
export LC_ALL=C

REPO="/home/honza/github/MDARC-Prod"
ENV_FILE="$REPO/.env"
BACKUP_DIR="$REPO/docs/backups"
CURRENT="$REPO/docs/db_sql-data.sql"
LOG_DIR="${HOME}/.local/state/mdarc"
LOG_FILE="$LOG_DIR/update-db-sql-data.log"
KEEP_DAYS=70

mkdir -p "$BACKUP_DIR" "$LOG_DIR"
touch "$LOG_FILE"
chmod 700 "$LOG_DIR"
chmod 600 "$LOG_FILE"

log() {
  printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S %Z')" "$*" >>"$LOG_FILE"
}

CNF_FILE=""
TMP_DUMP=""
cleanup() {
  if [[ -n "$CNF_FILE" ]]; then
    rm -f "$CNF_FILE"
  fi
  if [[ -n "$TMP_DUMP" && -f "$TMP_DUMP" ]]; then
    rm -f "$TMP_DUMP"
  fi
  if [[ -n "${DUMP_ERR:-}" && -f "$DUMP_ERR" ]]; then
    rm -f "$DUMP_ERR"
  fi
}
trap cleanup EXIT

exec 9>"$LOG_DIR/update-db-sql-data.lock"
if ! flock -n 9; then
  log "ERROR another dump is already running"
  exit 1
fi

if [[ ! -f "$ENV_FILE" ]]; then
  log "ERROR missing .env"
  exit 1
fi

CNF_FILE=$(mktemp "$LOG_DIR/mysql-client.XXXXXX.cnf")
chmod 600 "$CNF_FILE"

if ! DB_NAME=$(python3 - "$ENV_FILE" "$CNF_FILE" <<'PY'
import sys
from pathlib import Path

env_path, cnf_path = sys.argv[1], sys.argv[2]
wanted = {}
for raw in Path(env_path).read_text(encoding="utf-8", errors="replace").splitlines():
    line = raw.strip()
    if not line or line.startswith("#") or line.startswith(";"):
        continue
    if "=" not in line:
        continue
    key, val = line.split("=", 1)
    key = key.strip()
    val = val.strip()
    if len(val) >= 2 and val[0] == val[-1] and val[0] in "\"'":
        val = val[1:-1]
    if key.startswith("database.default."):
        wanted[key] = val

required = (
    "database.default.hostname",
    "database.default.username",
    "database.default.password",
    "database.default.database",
)
missing = [key for key in required if not wanted.get(key)]
if missing:
    sys.stderr.write("missing " + ", ".join(missing) + "\n")
    sys.exit(1)

def opt_escape(value: str) -> str:
    return value.replace("\\", "\\\\").replace('"', '\\"')

port = wanted.get("database.default.port") or "3306"
if not port.isdigit():
    sys.stderr.write("database port is not numeric\n")
    sys.exit(1)

lines = [
    "[client]",
    'host="%s"' % opt_escape(wanted["database.default.hostname"]),
    'user="%s"' % opt_escape(wanted["database.default.username"]),
    'password="%s"' % opt_escape(wanted["database.default.password"]),
    "port=%s" % port,
    "",
]
Path(cnf_path).write_text("\n".join(lines), encoding="utf-8")
print(wanted["database.default.database"])
PY
); then
  log "ERROR could not read database settings from .env"
  exit 1
fi

STAMP=$(date +%Y-%m-%d)
TMP_DUMP=$(mktemp "$BACKUP_DIR/.db_sql-data.XXXXXX")
chmod 600 "$TMP_DUMP"

DUMP_ERR=$(mktemp "$LOG_DIR/mysqldump-error.XXXXXX")
chmod 600 "$DUMP_ERR"
if ! mysqldump \
  --defaults-extra-file="$CNF_FILE" \
  --single-transaction \
  --routines \
  --triggers \
  --events \
  --no-tablespaces \
  --skip-column-statistics \
  --set-gtid-purged=OFF \
  --default-character-set=utf8mb4 \
  --result-file="$TMP_DUMP" \
  "$DB_NAME" 2>"$DUMP_ERR"
then
  detail=$(tr '\n' ' ' <"$DUMP_ERR" | sed 's/[[:space:]]\+/ /g; s/[[:space:]]$//')
  rm -f "$DUMP_ERR"
  if [[ -n "$detail" ]]; then
    log "ERROR mysqldump failed for database ${DB_NAME}: ${detail}"
  else
    log "ERROR mysqldump failed for database ${DB_NAME}"
  fi
  exit 1
fi
rm -f "$DUMP_ERR"

if ! grep -q "CREATE TABLE" "$TMP_DUMP"; then
  log "ERROR dump for ${DB_NAME} has no CREATE TABLE statements"
  exit 1
fi

DEST="$BACKUP_DIR/db_sql-data-${STAMP}.sql"
mv -f "$TMP_DUMP" "$DEST"
TMP_DUMP=""
chmod 600 "$DEST"
cp -f "$DEST" "$CURRENT"
chmod 600 "$CURRENT"

cutoff=$(date -d "${KEEP_DAYS} days ago" +%Y-%m-%d)
shopt -s nullglob
for backup in "$BACKUP_DIR"/db_sql-data-*.sql; do
  base=$(basename "$backup")
  dated=${base#db_sql-data-}
  dated=${dated%.sql}
  if [[ ! "$dated" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]]; then
    continue
  fi
  if [[ "$dated" < "$cutoff" || "$dated" == "$cutoff" ]]; then
    rm -f "$backup"
    log "deleted backup ${base}"
  fi
done

bytes=$(wc -c <"$DEST" | tr -d ' ')
log "OK wrote db_sql-data-${STAMP}.sql (${bytes} bytes) and updated docs/db_sql-data.sql"
