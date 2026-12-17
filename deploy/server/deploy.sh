#!/usr/bin/env bash
# Deploy or roll back lintasan.org on a server (docs/final/server-setup.md, K464). Run by the owner:
#   sudo /opt/apps/lintasan/src/deploy/server/deploy.sh <staging|production> <tag>
#   sudo /opt/apps/lintasan/src/deploy/server/deploy.sh <staging|production> --rollback
# <tag> is the first 12 characters of a commit on main whose image CI pushed to ghcr.io.
set -euo pipefail
APP=lintasan
ENV="${1:?usage: deploy.sh <staging|production> <tag>|--rollback}"
ARG="${2:?usage: deploy.sh <staging|production> <tag>|--rollback}"
case "$ENV" in staging|production) ;; *) echo "environment must be staging or production: $ENV" >&2; exit 2 ;; esac
ROOT="/opt/apps/$APP"
DIR="$ROOT/$ENV"
SRC="$ROOT/src"
cd "$DIR"

current="$(sed -n 's/^APP_TAG=//p' stack.env)"
glitchtip="$(sed -n 's/^GLITCHTIP_INGEST=//p' stack.env)"
rollback=0
if [ "$ARG" = --rollback ]; then
  [ -s previous-tag ] || { echo "no previous-tag: nothing to roll back to" >&2; exit 2; }
  TAG="$(cat previous-tag)"
  rollback=1
else
  TAG="$ARG"
fi
[[ "$TAG" =~ ^[0-9a-f]{12}$ ]] || { echo "tag must be 12 hex characters: $TAG" >&2; exit 2; }

# Compose files of a deploy folder; the GlitchTip network only when stack.env turns it on (K466).
files() {
  printf -- '-f %s/compose.yaml' "$1"
  [ "$glitchtip" = 1 ] && printf -- ' -f %s/compose.glitchtip.yaml' "$1"
  return 0
}

# 1. deploy/ from that commit, so compose and config always match the image
git -C "$SRC" fetch --quiet origin
mkdir -p "releases/$TAG"
git -C "$SRC" archive "$TAG" deploy | tar -x -C "releases/$TAG"
rm -rf deploy.new && cp -a "releases/$TAG/deploy" deploy.new

export APP_TAG="$TAG"
# shellcheck disable=SC2046 # files() prints separate words on purpose
dc() { docker compose -p "$APP-$ENV" $(files deploy.new) --env-file stack.env "$@"; }

# 2. images
dc pull --quiet

# 3. backup before a production deploy (not on rollback, not before the very first deploy)
if [ "$ENV" = production ] && [ "$rollback" = 0 ] && [ -d deploy ]; then
  "releases/$TAG/deploy/server/backup.sh" "$ENV" pre-deploy
fi

# 4. data services, then migrations (they must also work with the previous release; never rolled back)
dc up -d --wait db redis redis-cache
if [ "$rollback" = 0 ]; then
  dc run --rm migrate
fi

# 5. everything else, then the health route through the published port
port="$(sed -n 's/^APP_PORT=//p' stack.env)"
if ! dc up -d --wait --wait-timeout 300 --remove-orphans \
   || ! curl -fsS -m 10 -o /dev/null "http://127.0.0.1:$port/up"; then
  if [ -d deploy ] && [ -n "$current" ] && [ "$current" != "$TAG" ]; then
    echo "Deploy failed; going back to $current" >&2
    # shellcheck disable=SC2046
    APP_TAG="$current" docker compose -p "$APP-$ENV" $(files deploy) --env-file stack.env up -d --wait --remove-orphans
  else
    echo "Deploy failed and there is no earlier release to go back to" >&2
  fi
  exit 1
fi

# 6. remember: tag, previous tag, the deploy folder Compose reads from now on
rm -rf deploy && mv deploy.new deploy
sed -i "s/^APP_TAG=.*/APP_TAG=$TAG/" stack.env
if [ -n "$current" ] && [ "$current" != "$TAG" ]; then
  echo "$current" > previous-tag
fi
# shellcheck disable=SC2012 # release folders are 12-hex tags
ls -1t releases | tail -n +3 | xargs -r -I{} rm -rf "releases/{}"
docker image prune -f >/dev/null
echo "OK: $APP-$ENV runs $TAG"
