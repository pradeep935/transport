# Wheeltrack application (Laravel + Vue)

Design: `../docs/database-design.md`. Work plan: `../docs/task-list.md`.

## Run locally

Needs PHP 8.3+, Composer, Node 20+ and MySQL 8 (MAMP: port 8889).

```bash
composer install
npm install
cp .env.example .env        # then set DB_PASSWORD
php artisan key:generate
# create the databases `wheeltrack` and `wheeltrack_test` once
php artisan migrate --seed
npm run dev                 # keep running
php artisan serve --port=8010
```

Open http://localhost:8010. Run `php artisan test` before committing; tests use `wheeltrack_test`.

## Rules

- Every table has an `id`; every relation is a `*_id` foreign key.
- Master data lives in `database/seeders/data/masters.php`. Position = ID, so only add at the end.
- Status IDs are mirrored in `app/Enums`; a test keeps them in step.
- `.htaccess` in this folder blocks Apache on purpose. A server must serve only `public/`.
