# Skumar-Tailor

Admin application for invoice, customer, measurement, and inventory management.

## Local development

Run the backend and frontend in separate terminals. The Laravel app on port 8000 redirects browser pages to the Vue app on port 5173 during local development.

Backend:

```bash
cd backend
export PATH="$HOME/.local/bin:$PATH"
export PHPRC="$HOME/.local/php"
php artisan serve --host=127.0.0.1 --port=8000
```

Frontend:

```bash
cd frontend
npm run dev -- --host 127.0.0.1 --port 5173
```

Open `http://127.0.0.1:8000/` or `http://127.0.0.1:5173/`. The sign-in page is at `/login`.
