# Debugging Skumar-Tailor

Use this when the project does not run, especially on a new computer. For installation steps, see [SETUP.md](SETUP.md).

## 1. Check the machine first

Run these from the project root:

```bash
php8.2 -v                      # 8.2.x
php8.2 -m | grep -E 'pdo_mysql|mbstring|dom|curl|openssl'   # all five listed
composer --version
node -v                        # ^22.18.0 or >=24.12.0
mysql --version
```

On Ubuntu or Debian, missing PHP packages are installed like this (PHP 8.2 may need the `ppa:ondrej/php` repository on Ubuntu):

```bash
sudo apt install php8.2-cli php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip
```

On Windows or macOS, use `php` wherever these guides say `php8.2`, after checking that `php -v` shows 8.2.

## 2. Find the failing part

With both servers running:

| Check | Expected | If it fails |
|---|---|---|
| Open <http://127.0.0.1:8000/up> | Page loads | Laravel problem: see section 3 |
| Open <http://127.0.0.1:8000/api/v1/health> | JSON reply | Laravel routing or configuration |
| `php8.2 artisan migrate:status` in `backend/` | Every migration shows `Ran` | Database problem: see section 4 |
| Open <http://127.0.0.1:5173/login> | Sign-in form | Vue problem: see section 5 |

Where errors are written:

- Laravel: `backend/storage/logs/laravel.log` (the newest entry is at the bottom).
- Vue: the terminal running `npm run dev`.
- Browser: press `F12`, then look at the Console and Network tabs.

After changing `backend/.env`, run `php8.2 artisan config:clear` and restart the backend.

## 3. Backend errors

| Message or symptom | Fix |
|---|---|
| `vendor/autoload.php ... No such file` | Run `composer install` (SETUP.md, step 1) |
| `Your lock file does not contain a compatible set of packages` | Check that you ran Composer with PHP 8.2. Do not run `composer update` to get past it |
| 500 error mentioning `create_sid()` | PHP is too new. Use `php8.2` |
| `No application encryption key has been specified` | `cp .env.example .env` if needed, then `php8.2 artisan key:generate` |
| `Failed to open stream ... Permission denied` under `storage/` | `chmod -R u+rwX storage bootstrap/cache` |
| `Address already in use` on port 8000 | Another server is running. Stop it first |

## 4. Database errors

| Message | Fix |
|---|---|
| `could not find driver` | Install `php8.2-mysql`, and check `DB_CONNECTION=mysql` |
| `[2002] Connection refused` | Start MySQL, and check `DB_HOST` and `DB_PORT` |
| `[1045] Access denied for user` | Wrong `DB_USERNAME` or `DB_PASSWORD` |
| `[1044] Access denied ... to database` | The user has no rights on it. Run the `GRANT` in SETUP.md |
| `[1049] Unknown database` | Create the database (SETUP.md, step 2) |
| `Table '...' doesn't exist` | `php8.2 artisan migrate` |

## 5. Frontend errors

| Message or symptom | Fix |
|---|---|
| `Failed to resolve import "..."` | `npm ci`, then start again with `--force` added |
| `Unsupported engine` or Vite will not start | Update Node |
| Blank page | Read the browser Console (`F12`) |
| Vite starts on 5174 instead of 5173 | Stop the old server. Login only works from the addresses in `.env` |

## 6. Sign-in and permission errors

Open the app on `127.0.0.1`, not `localhost`.

| Message or symptom | Fix |
|---|---|
| `401` on `/auth/me` before signing in | Normal |
| `401` after signing in | Check `SANCTUM_STATEFUL_DOMAINS` and `FRONTEND_URL` in `backend/.env` |
| `419` or `CSRF token mismatch` | Clear the site's cookies, check the same settings, and reload |
| Network error or CORS error | Check the backend is running and `FRONTEND_URL` matches the address bar |
| No account to sign in with | `php8.2 artisan db:seed`, then `php8.2 artisan admin:create-super-admin` |
| `403`, or a menu item is missing | The admin's role lacks that permission. A Super Admin can change it under Roles |
| Measurement form has no fields | `php8.2 artisan db:seed` |
| Menu permissions missing after an update | `php8.2 artisan db:seed`, then sign in again |
| `429 Too Many Requests` | Wait a minute |
| Asked for your password while working | Normal for admins, roles and settings. It lasts 15 minutes |

## 7. Do not do these to fix an error

- `php artisan migrate:fresh` or `migrate:reset`: they erase your data.
- `composer update` or `npm update`: they change package versions. Use `composer install` and `npm ci`.
- Committing `backend/.env`: it holds your passwords.

## 8. Still stuck

Share the exact command, the full error message and the last entry of `laravel.log`. Remove passwords and `APP_KEY` first.
