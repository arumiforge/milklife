#!/usr/bin/env bash
# Daily and pre-deploy backup of lintasan.org: database, uploaded files, stack.env (K466).
#   sudo /opt/apps/lintasan/<env>/deploy/server/backup.sh <staging|production> [daily|pre-deploy]
# Keeps 7 days in <env>/backups; with <env>/restic.env present, also copies off-site with restic
# to lintasan's OWN bucket (never SIGRAK's) and keeps 14 daily, 8 weekly and 12 monthly snapshots.
set -euo pipefail
APP=lintasan
ENV="${1:?usage: backup.sh <staging|production> [daily|pre-deploy]}"
KIND="${2:-daily}"
case "$ENV" in staging|production) ;; *) echo "environment must be staging or production: $ENV" >&2; exit 2 ;; esac
case "$KIND" in daily|pre-deploy) ;; *) echo "kind must be daily or pre-deploy: $KIND" >&2; exit 2 ;; esac
DIR="/opt/apps/$APP/$ENV"
OUT="$DIR/backups"
ALPINE=alpine:3@sha256:deacde40308b959536d03736c06b3d40e090189155a25fe244ec5c606cf9dc2e
stamp="$(date +%Y%m%d-%H%M%S)"
umask 077
mkdir -p "$OUT" && chmod 700 "$OUT"

db="$(docker ps -q --filter "label=com.docker.compose.project=$APP-$ENV" --filter label=com.docker.compose.service=db)"
[ -n "$db" ] || { echo "backup $APP-$ENV: the db container is not running" >&2; exit 1; }

# Write to a temporary name first, so a failed dump never looks like a good backup.
docker exec "$db" pg_dump -U "$APP" -d "$APP" -Fc > "$OUT/db-$KIND-$stamp.dump.part"
mv "$OUT/db-$KIND-$stamp.dump.part" "$OUT/db-$KIND-$stamp.dump"
docker run --rm --network none -v "$APP-${ENV}_storage:/s:ro" -v "$OUT:/b" "$ALPINE" \
  sh -c "umask 077 && tar -czf /b/files-$KIND-$stamp.tar.gz -C /s ."
cp "$DIR/stack.env" "$OUT/stack.env-$stamp"

find "$OUT" -type f -mtime +7 -delete

# Off-site: restic.env (mode 600) holds RESTIC_REPOSITORY, RESTIC_PASSWORD_FILE and the bucket keys.
if [ -f "$DIR/restic.env" ]; then
  set -a
  # shellcheck disable=SC1091 # restic.env exists only on the server
  . "$DIR/restic.env"
  set +a
  restic backup --quiet --tag "$APP-$ENV" "$OUT"
  restic forget --quiet --tag "$APP-$ENV" --keep-daily 14 --keep-weekly 8 --keep-monthly 12 --prune
fi
echo "backup $APP-$ENV $KIND $stamp ok"
