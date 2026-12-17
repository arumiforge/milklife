# syntax=docker/dockerfile:1
# One image for every process role of lintasan.org (docs/final/server-setup.md, K461, K464).
# Built and scanned in CI (.github/workflows/image.yml) and pulled from ghcr.io; servers never build it.
# The role is the command: web (Octane, default), horizon, scheduler, migrate (deploy/docker/role).
# Base images are pinned by digest; Renovate or Dependabot keeps them current.

ARG PHP_IMAGE=dunglas/frankenphp:1-php8.5-alpine@sha256:8870212ca8490c94509d5410f6bd7414298234b515b13d5bf68eb0f09a742414
ARG COMPOSER_IMAGE=composer:2@sha256:513292111b748cce9a7a781a50a2a8d8cdffbb7d846d8c9434fa6ef43068e818
ARG NODE_IMAGE=node:26-alpine@sha256:df75aada7d777a1df91caffb68473c444bd6c9704280d878e6d66b4f638a58d3

# --- PHP packages (no dev packages) ------------------------------------------
FROM ${COMPOSER_IMAGE} AS vendor
WORKDIR /src
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress --ignore-platform-reqs
COPY . .
# --no-scripts: the package manifest is built at start by `php artisan config:cache` (deploy/docker/role).
RUN composer dump-autoload --classmap-authoritative --no-dev --no-scripts

# --- Frontend assets (Vite + pnpm at the version pinned in package.json, K460) --
FROM ${NODE_IMAGE} AS assets
WORKDIR /src
ENV PNPM_HOME=/pnpm CI=true
COPY package.json pnpm-lock.yaml .npmrc ./
# The optional secret carries the Hugeicons Pro licence key once F19-03 adds the package (K418).
RUN --mount=type=secret,id=hugeicons_pro_token,required=false \
    npm install -g --no-fund --no-audit "pnpm@$(node -p 'require("./package.json").packageManager.split("@")[1]')" \
 && if [ -s /run/secrets/hugeicons_pro_token ]; then export HUGEICONS_PRO_TOKEN="$(cat /run/secrets/hugeicons_pro_token)"; fi \
 && pnpm install --frozen-lockfile
COPY . .
COPY --from=vendor /src/vendor ./vendor
RUN pnpm run build

# --- Runtime -------------------------------------------------------------------
FROM ${PHP_IMAGE} AS runtime
ARG APP_REVISION=unknown
LABEL org.opencontainers.image.revision="${APP_REVISION}"

RUN apk upgrade --no-cache \
 && apk add --no-cache libcap \
 && install-php-extensions pdo_pgsql redis pcntl intl zip bcmath gd opcache \
 && addgroup -S app && adduser -S -G app -h /app app \
 # Port 8000 needs no privileged-port capability; dropping it lets the binary run with cap_drop: ALL.
 && setcap -r /usr/local/bin/frankenphp \
 && apk del libcap \
 && rm -f /usr/local/bin/install-php-extensions

WORKDIR /app
COPY --chown=root:root . .
COPY --from=vendor --chown=root:root /src/vendor ./vendor
COPY --from=assets --chown=root:root /src/public/build ./public/build
COPY deploy/docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY deploy/docker/role /usr/local/bin/role
# storage/app becomes the uploads volume: it starts with this owner, so the app user can write it.
RUN rm -rf node_modules tests .git deploy/server \
 && mkdir -p storage/app/public storage/app/private && chown -R app:app storage/app \
 && chmod 0755 /usr/local/bin/role

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    OCTANE_SERVER=frankenphp \
    APP_REVISION=${APP_REVISION} \
    XDG_CONFIG_HOME=/tmp/caddy-config \
    XDG_DATA_HOME=/tmp/caddy-data

USER app
EXPOSE 8000
HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=3 \
  CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/up') === false ? 1 : 0);"
ENTRYPOINT ["/usr/local/bin/role"]
CMD ["web"]
