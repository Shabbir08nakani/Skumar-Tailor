# Running Skumar-Tailor locally

The backend is Laravel (`backend/`, port 8000) and the frontend is Vue with Vite (`frontend/`, port 5173).

## Requirements

- **PHP 8.2.** Use `php8.2`. With PHP 8.5 or 8.6 the installed Laravel version returned a 500 error.
- Composer
- Node `^22.18.0` or `>=24.12.0`
- MySQL

## Start the servers (every day)

Make sure your local MySQL server is running:

```bash
sudo systemctl start mysql
```

Terminal 1, backend:

```bash
cd backend
php8.2 artisan serve --host=127.0.0.1 --port=8000
```

Terminal 2, frontend:

```bash
cd frontend
npm run dev -- --host 127.0.0.1 --port 5173
```

Open <http://127.0.0.1:5173/login>. Press `Ctrl+C` in each terminal to stop.

Use `127.0.0.1`, not `localhost`. The frontend calls the API on `127.0.0.1`, so the login cookie does not work from `localhost`.

## First-time setup

### 1. Install dependencies

```bash
cd backend
php8.2 "$(command -v composer)" install
cp .env.example .env          # only if .env does not exist
php8.2 artisan key:generate   # only for a new .env

cd ../frontend
npm ci
```

### 2. Create the database

Open the MySQL shell:

```bash
sudo mysql
```

Then create the database and a user for the app, choosing your own password:

```sql
CREATE DATABASE skumar_tailor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'skumar_tailor'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON skumar_tailor.* TO 'skumar_tailor'@'localhost';
```

Then set these in `backend/.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skumar_tailor
DB_USERNAME=skumar_tailor
DB_PASSWORD=your_password

FRONTEND_URL=http://127.0.0.1:5173
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,localhost:5173
```

### 3. Create the tables, roles and first admin

```bash
cd backend
php8.2 artisan migrate
php8.2 artisan db:seed
php8.2 artisan admin:create-super-admin
```

The password needs at least 12 characters, with upper and lower case letters, a number and a symbol.

## After pulling new code

```bash
cd backend
php8.2 "$(command -v composer)" install
php8.2 artisan migrate
php8.2 artisan db:seed

cd ../frontend
npm ci
```

Restart both servers afterwards. Also check `backend/.env.example` for new settings.

## Troubleshooting

| Problem | Fix |
|---|---|
| `Failed to resolve import "..."` in the browser | Run `npm ci` in `frontend/`, then restart with `npm run dev -- --host 127.0.0.1 --port 5173 --force` |
| 500 error mentioning `create_sid()` | You used `php`. Use `php8.2` |
| `could not find driver` | `.env` is set to SQLite. Use the MySQL settings above |
| Database connection refused | Start MySQL and check `DB_PORT` |
| Login does not stay signed in | Open the app on `127.0.0.1` and check `SANCTUM_STATEFUL_DOMAINS` |
| Port already in use | Another server is still running. Stop it first |

## Known gap

Backend tests do not run yet: `phpunit.xml` is not in the repository (the root `.gitignore` excludes `backend/phpunit.xml`).
