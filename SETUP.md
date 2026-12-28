# Running Skumar-Tailor locally

> To run the whole app without installing PHP, Node or MySQL, use Docker: see [DOCKER.md](DOCKER.md).

The backend is Laravel (`backend/`, port 8000) and the frontend is Vue with Vite (`frontend/`, port 5173).

If something does not work, see [DEBUGGING.md](DEBUGGING.md).

## Requirements

- **PHP 8.2.** Use `php8.2`. With PHP 8.5 or 8.6 the installed Laravel version returned a 500 error.
- PHP extensions: `pdo_mysql`, `mbstring`, `dom`, `curl`, `openssl`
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

See [DEBUGGING.md](DEBUGGING.md).

## Forgotten password

On the server, in `backend/`:

```bash
php8.2 artisan admin:reset-password owner@example.com
```

## Going live

`php artisan serve` and `npm run dev` are for development only. On the live server:

1. Serve `backend/public` with Nginx or Apache and PHP 8.2 FPM, over HTTPS.
2. Set these in `backend/.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com
FRONTEND_URL=https://app.example.com
SANCTUM_STATEFUL_DOMAINS=app.example.com
SESSION_DOMAIN=.example.com
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
```

The app and the API must share a parent domain, or sign-in will not work.

3. Install and prepare the backend:

```bash
php8.2 "$(command -v composer)" install --no-dev --optimize-autoloader
php8.2 artisan migrate --force
php8.2 artisan db:seed --force
php8.2 artisan config:cache
php8.2 artisan route:cache
```

4. Build the frontend with the API address, then serve `frontend/dist`. Send unknown paths to `index.html`.

```bash
VITE_API_BASE_URL=https://api.example.com npm run build
```

5. Back up the database every day, and test restoring it.

## Tests

The backend tests erase their database, so they use a separate one. Create it once and give your database user access:

```sql
CREATE DATABASE skumar_tailor_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON skumar_tailor_test.* TO 'skumar_tailor'@'localhost';
```

```bash
cd backend
php8.2 artisan test

cd ../frontend
npm run test:unit -- --run
npm run build
```
