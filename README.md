# Orbit API

Laravel 13 JSON API for [Orbit](https://github.com/andrawsMalallah/orbit-be), a personal portfolio site. Pairs with the Vue SPA in [`orbit-fe`](https://github.com/andrawsMalallah/orbit-fe).

## Stack

- PHP 8.4+, Laravel 13, PostgreSQL
- Sanctum token auth (admin only)
- Public endpoints: projects, pages (about/contact), site settings, contact form
- Emails through Brevo's web API, sent during the request (no queue): a new message alert to the admin, and "Forgot password?" links

## Local setup

```powershell
cd backend
composer install
cp .env.example .env
# Set DB_PASSWORD in .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

| Setting | Value |
|---------|-------|
| `APP_URL` | `http://localhost:8000` |
| `FRONTEND_URL` | `http://localhost:5173` |
| `DB_DATABASE` | `orbit` |
| `MAIL_MAILER` | `log` (emails go to `storage/logs/laravel.log`), or `brevo` to really send them |

**Seeder:** creates the admin account (`admin@gmail.com` / `11111111`), the settings and the About and Contact pages, only where they are missing. Anyone can read this password here, so change the email and password in the dashboard (Profile) right after seeding a live database.

**Health check:** `GET /up`

## Commands

```powershell
php artisan test          # Run tests
vendor\bin\pint           # Format PHP
composer run dev          # php artisan serve (API only)
```

## Deploy checklist

1. `php artisan migrate --force`
2. `php artisan storage:link`
3. Set `APP_URL`, `FRONTEND_URL` (the live site first, because reset links point there), `CLIENT_IP_HEADER`, and database credentials
4. Ensure `APP_DEBUG=false` in production
5. Set up file storage, because Render's disk is wiped on every restart:
   - In Neon, create a **public-read** bucket and a credential with `storage:read` and `storage:write`
   - Set `FILESYSTEM_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION=eu-central-1`, `AWS_BUCKET`, `AWS_ENDPOINT` (Neon's `AWS_ENDPOINT_URL_S3`) and `AWS_USE_PATH_STYLE_ENDPOINT=true`
6. Set up email: `MAIL_MAILER=brevo`, `BREVO_API_KEY`, and `MAIL_FROM_ADDRESS` (a sender verified in Brevo)

## Frontend

See the `Frontend/` repo. Set `VITE_API_URL` to `{APP_URL}/api`.
