# Fishing Business Management

Laravel 13 application for running a fish trading business, designed to grow into a multi-company SaaS.

## Modules
Purchases and purchase orders, direct sales and sales orders, consignments to market agents,
FIFO stock with cold storage, temperature log and wastage, daily rates, payments and receipts,
party statements, expenses and income, deliveries and vehicles, employees and attendance,
reports (with CSV and print), alerts, roles and permissions, branches, audit log, SaaS administration.

## Setup
```
composer install
php artisan migrate
php artisan db:seed      # fresh installs only print a generated admin password
php artisan storage:link
```
Set `SEED_ADMIN_EMAIL` / `SEED_ADMIN_PASSWORD` in `.env` to choose the first account.

## Upgrading an existing installation
1. **Back up the database and `storage/app`** (the upgrade cannot be rolled back with `migrate:rollback`).
2. `composer dump-autoload && php artisan migrate --force && php artisan storage:link`

Existing data is assigned to the first company and its "Main Branch".

## Daily workflow
1. Add fish, market agents, customers and suppliers. Enter opening balances and opening stock.
2. Record purchases into a storage location (stock goes up, supplier balance goes up).
3. Dispatch a consignment (stock goes down). Add the arrival date, then the agent's bill (agent balance goes up).
4. Or record a direct sale (stock goes down, customer balance goes up).
5. Record receipts and payments; they settle the chosen bill, otherwise the oldest dues first.

## Production checklist
`APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`, a real `MAIL_MAILER`
(needed for password resets), a database password, and scheduled backups.

## Architecture notes
- **Tenancy:** shared database; models use `BelongsToCompany` (global scope). New business tables need
  `company_id` and that trait. Validate foreign keys with a company-scoped `exists` rule.
- **Business rules** live in `app/Services` (stock, accounts, trade, consignment), not in controllers.
- **Master screens** extend `ResourceController` and only declare their fields.
- **Permissions** are listed in `app/Support/Modules.php`.
- **API:** read-only JSON under `/api/v1` with bearer tokens created on the profile page.

## Tests
`php artisan test` (in-memory SQLite).
