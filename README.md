# Agri Staff Bulk Data Feeder

Laravel admin and mobile API for the agriculture staff directory.

## Server setup

1. Point the domain document root to this project folder, or to `public` if the host uses the standard Laravel layout.
2. Copy `.env.example` to `.env`.
3. Set `APP_KEY`, database credentials, `APP_URL`, and `AGRI_API_TOKEN`.
4. Run:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan storage:link
```

5. Make `storage` and `bootstrap/cache` writable.

## Important

- This app uses the existing live directory database. Do not run `php artisan migrate` against that live database.
- Keep `.env` off GitHub.
- Mobile API URLs stay `/api/contacts.php`, `/api/references.php`, and `/api/versions.php`.
- Send the API token in `X-Api-Token` or `Authorization: Bearer`. Query-string tokens are rejected.

## Local XAMPP

```text
http://localhost/agristaff-laravel/login
```
