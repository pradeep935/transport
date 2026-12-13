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

## OTPs while developing

No SMS or email provider is connected. In the `local` environment each code is written to `storage/logs/otp.log`; any other environment refuses to send. Limits are in `config/otp.php`.

The Terms and Privacy text in `database/seeders/data/policies.json` needs a legal review before launch. Changed text must be added as a new version, never edited in place.

## Trying the workspace

```bash
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder   # developer machines only
```

| Role | Mobile |
|---|---|
| Manufacturer | 9000000001 |
| Transporter | 9000000002 |
| Owner driver | 9812345610 |

Password for all three: `demo12345`.

## Registering a new account

After sign-up, `/onboarding` asks for the profile and KYC details for the chosen account type. Answers are kept (encrypted) in `onboarding_drafts`; party, driver, organization and vehicle rows are created on submit.

No verification provider is connected, so every ID, licence and business number waits for manual review in the admin panel (below). The same decisions work from the command line:

```bash
php artisan account:decide 9876543210 approve
php artisan account:decide 9876543210 info --remarks="Upload a clearer RC."
php artisan account:decide 9876543210 reject --remarks="Reason"
```

A transporter driver is approved by their transporter (Fleet → People Requests).

## Admin panel

`/admin` has its own login, separate from customer accounts: registration queues, approve / ask for more / reject (with the files to upload again), suspend and restore, approval of newly added vehicles, and the audit log.

```bash
php artisan admin:create you@example.com --name="Your Name"     # add --reviewer for no suspend right
```

On developer machines `DemoSeeder` also creates `admin@demo.test` with password `demo12345`.

Uploads are limited to 5 MB per file, so PHP needs `upload_max_filesize` of at least 5M and `post_max_size` of about 30M.

## Layout

- `resources/js/Components/ui` — general pieces (card, table, tabs, chips, modal, fields).
- `resources/js/Components/workspace` — load, vehicle, invoice and post pieces shared between screens.
- `app/Onboarding` — registration steps (`Steps.php` holds every field and its rules), progress and submission.
- `app/Support/Workspace.php` — which party the signed-in user acts for. Every query and Policy uses it.

## Rules

- Every table has an `id`; every relation is a `*_id` foreign key.
- Master data lives in `database/seeders/data/masters.php`. Position = ID, so only add at the end.
- Status IDs are mirrored in `app/Enums`; a test keeps them in step.
- `.htaccess` in this folder blocks Apache on purpose. A server must serve only `public/`.

## Drivers, companies and staff

- Owner drivers have a Dashboard in the workspace menu; transporter drivers sign in to `/driver`.
- Companies manage their profile, representatives, vehicle assignment, documents and audit log under `/app/company/...`.
- Staff: reported posts at `/admin/reports`, staff logins at `/admin/staff`, two-factor login at `/admin/security`.
- A new admin: `php artisan admin:create you@example.com --name="Your Name"`.

## Good to know

- The application time zone is `Asia/Kolkata`; dates are made with PHP `date()`.
- Database queries for a table live in that table's model.
- Hindi text is in `resources/js/i18n/`. A new English string on screen needs a line in `app.js` there.
- To scan uploads for viruses, install ClamAV and set `FILE_SCANNER` in `.env`.

## Demo data (developer machines only)

`php artisan db:seed --class=DemoSeeder`, password `demo12345`: manufacturer 9000000001, transporter 9000000002, owner driver 9812345610, transporter driver 9812345601, admin admin@demo.test.

For showing the product to a client, `php artisan db:seed --class=ShowcaseSeeder` adds a fuller, made-up business on top: company profiles, fleet papers, six months of trips and payments, open loads, community posts and two registrations waiting for the admin.

