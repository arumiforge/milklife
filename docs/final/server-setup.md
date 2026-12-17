# lintasan.org on the server

How the owner runs lintasan.org on `sigrak-1`, next to SIGRAK (Version A of the Arumi Studios server guide, §1–§7 and §10; K464–K466). Agents only change the files in the repository. Everything on the server below is done by the owner.

## How it fits together

| Piece | Where |
|---|---|
| Image | Built, scanned (Trivy) and pushed by `.github/workflows/image.yml` on every push to `main`: `ghcr.io/arumiforge/lintasan:<first 12 characters of the commit>`. Pull requests build and scan only. The server never builds. |
| Stack | `deploy/compose.yaml`: `web` (Octane), `horizon`, `scheduler`, `migrate` (tools profile), `db` (PostgreSQL 18), `redis` (queues, sessions; persistent), `redis-cache` (cache; evicts), `gotenberg` (PDF, K449). Compose project `lintasan-<env>`, its own network and volumes. |
| Process roles | One image; the command picks the role (`deploy/docker/role`): `web`, `horizon`, `scheduler`, `migrate`. |
| Server scripts | `deploy/server/deploy.sh` (deploy, rollback), `deploy/server/backup.sh` (daily and pre-deploy backup), `deploy/server/check-app` (read-only check for the server's `check.sh`). |
| Settings and secrets | `/opt/apps/lintasan/<env>/stack.env` (mode 600), from `deploy/stack.env.example`. Never in git or chat. |
| Public traffic | sigrak-1's Cloudflare Tunnel → `http://127.0.0.1:8191`. The port is published on loopback only. |

On the server:

```
/opt/apps/lintasan/
  src/                    read-only checkout of the repository (deploy key)
  check-app -> src/deploy/server/check-app
  production/
    stack.env             secrets and settings (mode 600)
    restic.env            off-site backup settings (mode 600)
    deploy/               the deploy folder of the running tag (Compose reads from here)
    releases/<tag>/       the last two deploy folders
    backups/              7 days of local backups
    previous-tag          the tag a rollback returns to
```

## First setup (owner, on `sigrak-1`)

1. Check the server and the taken ports. SIGRAK uses 8192–8199; lintasan.org takes **8191**.

   ```bash
   sudo bash /opt/apps/sigrak/src/deploy/server/base/check.sh
   ```

   ```bash
   sudo cat /opt/apps/PORTS
   ```

2. Deploy key: create a read-only deploy key for `arumiforge/milklife`, add the SSH alias `github-lintasan` in `/root/.ssh/config`, then clone:

   ```bash
   sudo git clone github-lintasan:arumiforge/milklife.git /opt/apps/lintasan/src
   ```

3. GHCR: the server is already logged in to `ghcr.io` with a read-only `read:packages` token of the `arumiforge` account, so it can pull `ghcr.io/arumiforge/lintasan`. The package is created by the first push from `main` and is private; leave it private.

4. Settings: create the folder and `stack.env` from `deploy/stack.env.example`. Make each secret with `openssl rand -hex 32` on the server and `APP_KEY` with `php artisan key:generate --show` on a laptop. Set `APP_ENV=production`, `APP_PORT=8191`, `APP_TAG=<first tag>`.

   ```bash
   sudo mkdir -p /opt/apps/lintasan/production/backups
   ```

   ```bash
   sudo install -m 600 /opt/apps/lintasan/src/deploy/stack.env.example /opt/apps/lintasan/production/stack.env
   ```

   ```bash
   sudo nano /opt/apps/lintasan/production/stack.env
   ```

5. Add this line to `/opt/apps/PORTS`:

   ```
   8191 lintasan-production lintasan.org
   ```

6. First deploy. `<tag>` is the 12-character tag shown in the summary of the `Image` workflow run on `main`. The first run skips the pre-deploy backup because nothing runs yet.

   ```bash
   sudo /opt/apps/lintasan/src/deploy/server/deploy.sh production <tag>
   ```

7. Cloudflare: on **sigrak-1's existing tunnel** add the public hostnames `lintasan.org` and `*.lintasan.org` (championship pages, K432), both → `http://127.0.0.1:8191`. Admin-only or staging hostnames get a Cloudflare Access application first.

8. Link the check and schedule the backup. Choose a time that does not overlap SIGRAK's backups; 02:17 is an example.

   ```bash
   sudo ln -s /opt/apps/lintasan/src/deploy/server/check-app /opt/apps/lintasan/check-app
   ```

   `/etc/cron.d/lintasan-backup`:

   ```
   17 2 * * * root /opt/apps/lintasan/production/deploy/server/backup.sh production daily >> /var/log/lintasan-backup.log 2>&1
   ```

9. Off-site backup: install `restic` on the host, create a bucket of lintasan's own at any S3-compatible provider (never SIGRAK's bucket), and write `/opt/apps/lintasan/production/restic.env` (mode 600):

   ```
   RESTIC_REPOSITORY=s3:https://<endpoint>/<bucket>/lintasan-production
   RESTIC_PASSWORD_FILE=/opt/apps/lintasan/production/restic.password
   AWS_ACCESS_KEY_ID=<key with access to this bucket only>
   AWS_SECRET_ACCESS_KEY=<secret>
   ```

   Keep the restic password in the password manager as well; without it the copy cannot be read. Initialise the repository once:

   ```bash
   sudo bash -c 'set -a; . /opt/apps/lintasan/production/restic.env; restic init'
   ```

10. Check everything; "App: lintasan" should show only `[ok]` lines.

    ```bash
    sudo bash /opt/apps/sigrak/src/deploy/server/base/check.sh
    ```

11. Monitoring: see [Monitoring](#monitoring).

## Deploy, rollback, day-to-day

Deploy a new tag. In production this first makes a pre-deploy backup, then pulls, migrates, starts the stack, and checks `/up`. If the new version does not become healthy, it goes back to the running tag by itself.

```bash
sudo /opt/apps/lintasan/src/deploy/server/deploy.sh production <tag>
```

Go back to the tag that ran before the last deploy. A rollback does not undo migrations: migrations must stay backward-compatible for one release.

```bash
sudo /opt/apps/lintasan/src/deploy/server/deploy.sh production --rollback
```

Day-to-day commands:

```bash
cd /opt/apps/lintasan/production
dc() { docker compose -p lintasan-production -f deploy/compose.yaml --env-file stack.env "$@"; }
dc ps
dc logs -f --tail 100 web
dc exec web php artisan tinker
```

## Resources on a shared server

SIGRAK's memory limits cover most of sigrak-1 (about 20.3 of 23 GiB), so lintasan.org competes with SIGRAK for CPU and memory. SIGRAK already wins CPU under load through its own weights (its D-671, D-674); lintasan.org sets nothing for that.

- Users first, background later (K465): `web`, `db`, `redis` and `redis-cache` have no CPU limit and the default weight; `horizon`, `scheduler` and `gotenberg` keep a CPU limit (`HORIZON_CPUS`, 0.5, `GOTENBERG_CPUS`) and `cpu_shares: 512`, so they yield when users are busy.
- Keep the memory limits in `stack.env` (`WEB_MEMORY`, `HORIZON_MEMORY`, `DB_MEMORY`, `GOTENBERG_MEMORY`): memory cannot be shared gracefully, and without a limit the kernel's OOM killer may pick SIGRAK's PostgreSQL.
- Octane workers and Horizon processes are fixed numbers (K465): `WEB_WORKERS` is the number of cores `web` should use (never `auto`, which counts every core of the host) and `HORIZON_PROCESSES` about `HORIZON_CPUS`; the `high` queue has one more process of its own. Start small (2 each, `DB_SHARED_BUFFERS=256MB`) and raise only after watching Netdata.
- Horizon raises a "long wait" notice when `high` waits over 60 s or `low` over 900 s; deadline jobs go to `high`, exports and imports to `low`.
- Schedule heavy jobs and backups outside school hours.

What `deploy/compose.yaml` never does on sigrak-1 (SIGRAK's `docs/server/aplikasi-lain.md`): `network_mode: host` or `container:…`, `privileged`, `pid`/`ipc`/`userns_mode: host`, `cap_add`, `devices`, unconfined `security_opt`, the Docker socket, SIGRAK's volumes (`sigrak-*`), `volumes_from` a SIGRAK container, bind mounts under `/opt/apps/sigrak`, any `sigrak-*` network, or a project or container name starting with `sigrak-`. Check any change to the compose files against this list.

Signs it is time for its own VPS (Netdata): memory "available" below 2 GB for long periods, swap in use, CPU above 70 % at busy hours, CPU steal rising, or SIGRAK pages slowing while lintasan.org is busy. Moving is a later decision (guide §8–§9, not taken now).

Not covered by SIGRAK: SIGRAK's standby server `sigrak-2` and SIGRAK's backup jobs do not include lintasan.org; it has its own backups. SIGRAK's CrowdSec reads only SIGRAK's nginx logs, so lintasan.org relies on Cloudflare's WAF and rate-limiting rules for its hostnames.

## Backups and restore

`backup.sh` saves the database (`pg_dump -Fc`), the uploaded files, and `stack.env` into `production/backups/` (kept 7 days), and with `restic.env` present copies them to lintasan's own bucket (14 daily, 8 weekly, 12 monthly snapshots; K466). `deploy.sh` runs it before every production deploy.

Practise a restore once before calling backups done (F19-37), into a scratch database, never the live one:

```bash
cd /opt/apps/lintasan/production
dc() { docker compose -p lintasan-production -f deploy/compose.yaml --env-file stack.env "$@"; }
dc exec -T db createdb -U lintasan restore_check
dc exec -T db pg_restore -U lintasan -d restore_check --no-owner < backups/db-daily-<stamp>.dump
dc exec -T db psql -U lintasan -d restore_check -c '\dt'
dc exec -T db dropdb -U lintasan restore_check
```

## Monitoring

SIGRAK's ops panels on sigrak-1 (behind Cloudflare Access) serve lintasan.org too.

- **Uptime Kuma (now):** a monitor group `lintasan` with an HTTP monitor `https://lintasan.org/up` (also proves the tunnel works); optionally "Docker container" monitors for `lintasan-production-horizon-1` and `lintasan-production-db-1`. Same Telegram notification as SIGRAK.
- **Netdata (now):** nothing to do; it shows the `lintasan-production-*` containers by itself.
- **GlitchTip (off for now, K466):** the app already carries `sentry/sentry-laravel`, which sends nothing while `SENTRY_LARAVEL_DSN` is empty. Personal data is filtered before any DSN, fixed in `config/sentry.php` (not in `stack.env`): no default PII, no request bodies, no SQL bindings, and `ScrubPersonalData` removes names, ID numbers, email, phone, IP, cookies, tokens and form contents. Errors travel over the internal network `lintasan-ops-ingest`, shared only with SIGRAK's `glitchtip-ingest` proxy, which passes only `POST /api/<id>/envelope/` and `/store/`. To turn it on (nothing changes in SIGRAK's repository; exact steps in SIGRAK's `docs/server/aplikasi-lain.md`):
  1. On sigrak-1: add `lintasan` to `OPS_APPS` in `/opt/apps/sigrak/ops/stack.env`, run `sudo bash /opt/apps/sigrak/src/deploy/ops/networks.sh --apps` (it makes the network), and add the app to `/opt/apps/sigrak/ops/compose.apps.yaml`.
  2. In GlitchTip: its own organization `lintasan` with projects `lintasan-server` and `lintasan-browser`, their own alert rules and rate limits; lintasan.org's people are never invited to SIGRAK's organization; 2FA on every account.
  3. In `stack.env`: `GLITCHTIP_INGEST=1` and `SENTRY_LARAVEL_DSN=http://<key>@glitchtip:8000/<project id>`, then deploy the running tag again. `deploy.sh` then adds `deploy/compose.glitchtip.yaml`, which puts `web`, `horizon` and `scheduler` on that network.

  Never join lintasan.org to any `sigrak-*` network: SIGRAK's app containers and databases sit on them, and SIGRAK's `networks.sh` reports foreign containers. Browser errors come later through the app itself (`tunnel: '/errors'`, a throttled `POST /errors` route that forwards to the `lintasan-browser` DSN); the GlitchTip host never goes into the browser.
- **PgHero, Portainer, Backrest:** not shared; they are SIGRAK's only. lintasan.org keeps its own backups.

## Staging

`staging.lintasan.org` runs the same files on its own server (K419): `/opt/apps/lintasan/staging/`, compose project `lintasan-staging`, `deploy.sh staging <tag>`, and `backup.sh staging`. Preparing that server is a later task. Until then, try a new tag's deploy and `--rollback` with care in production, right after a pre-deploy backup.

## Checklist

- [ ] `Image` workflow green on `main`, image `ghcr.io/arumiforge/lintasan:<tag>` exists
- [ ] `/opt/apps/lintasan/{src,production}` in place, `stack.env` and `restic.env` mode 600, PORTS line added
- [ ] `deploy.sh production <tag>` works; `--rollback` tried once
- [ ] `lintasan.org` and `*.lintasan.org` answer through the tunnel; admin-only hostnames behind Access
- [ ] `check.sh` shows "App: lintasan" with `[ok]` lines
- [ ] Daily backup runs, restic copy in lintasan's own bucket, one restore practised
- [ ] Uptime Kuma monitor in the `lintasan` group; containers visible in Netdata
- [ ] GlitchTip: off until SIGRAK's side is ready (`GLITCHTIP_INGEST=0`, empty DSN)
- [ ] `WEB_WORKERS` matches the cores `web` should use; compose files use nothing from the never-list above
