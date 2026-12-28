# Running with Docker

This runs the whole app, including its own MySQL. You need only Docker with Compose v2 (`docker compose version`).
PHP, Node and MySQL do not need to be installed. For development with live reload, use [SETUP.md](SETUP.md).

## First run

```bash
./docker/setup.sh                 # writes .env with random secrets
docker compose up -d --build      # a few minutes the first time
docker compose exec app php artisan admin:create-super-admin
```

Open http://localhost:8080.

The database starts **empty**. Data entered in a non-Docker setup is not copied over.

## What runs

| Service | What it is | Reachable at |
|---|---|---|
| `web` | Nginx with the built Vue app, passing `/api` to PHP | http://localhost:8080 |
| `app` | Laravel on PHP 8.2. Migrates the database each time it starts | inside Docker only |
| `db` | MySQL 8.4, data kept in the `skumar-tailor_dbdata` volume | `127.0.0.1:3308` |

The containers start again by themselves after a reboot.

## Everyday commands

```bash
docker compose ps                 # all three should say "healthy"
docker compose logs -f app        # errors from Laravel and PHP
docker compose down               # stop. Data is kept
docker compose up -d --build      # start, or apply a code change
docker compose exec app php artisan admin:reset-password someone@example.com
```

**`docker compose down -v` deletes the database.** Do not use `-v` unless you mean that.

## Backups

```bash
./docker/backup.sh                                   # writes backups/skumar-tailor-DATE.sql.gz
./docker/restore.sh backups/skumar-tailor-DATE.sql.gz  # replaces all current data, after asking and saving a copy
```

Backups are not automatic. Run one daily (for example from `cron`) and copy it to another drive.
Keep a copy of `.env` somewhere safe too.

## Other devices on the same network

In `.env`, using this computer's address (here `192.168.1.20`), then run `docker compose up -d`:

```
APP_BIND=0.0.0.0
APP_URL=http://192.168.1.20:8080
APP_DOMAINS=localhost:8080,127.0.0.1:8080,192.168.1.20:8080
```

This is plain HTTP, so passwords travel unencrypted. Use it only on a network you trust.

## On the internet

Put an HTTPS proxy in front of port 8080, set `APP_URL` and `APP_DOMAINS` to the real domain,
and set `SESSION_SECURE_COOKIE=true`.
Also set `TRUSTED_PROXIES` to the address the proxy's requests arrive from (`docker compose logs web` shows it),
so the audit log and sign-in limits see each visitor. Set it only while `APP_BIND` is `127.0.0.1`. **This has not been tried on a real server.**

## Problems

| What you see | What to do |
|---|---|
| `Run ./docker/setup.sh first` | `.env` is missing or incomplete |
| `port is already allocated` | Change `APP_PORT` (and `APP_URL`, `APP_DOMAINS`) or `DB_HOST_PORT` in `.env` |
| Sign-in works, then returns to the sign-in page | The address in the browser is not listed in `APP_DOMAINS` |
| `Access denied` in the `app` logs | `.env` passwords differ from the ones the database was created with. Restore the old `.env` |

## Tests

The automated tests run on the computer, not in the image. With the setup from SETUP.md, point them at this database:

```bash
cd backend
DB_HOST=127.0.0.1 DB_PORT=3308 DB_USERNAME=skumar \
DB_PASSWORD="$(grep '^DB_PASSWORD=' ../.env | cut -d= -f2)" php artisan test
```

They use the separate `skumar_tailor_test` database and leave your data alone.
