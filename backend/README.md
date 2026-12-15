# Titip Kebaikan Reborn — Backend

Laravel 13 API for Titip Kebaikan Reborn. This directory is the business
authority: authentication, authorization, validation, domain rules, and
persistence under `/api/v1`.

## Quick start

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=CategorySeeder   # reference data — safe on any env
php artisan db:seed                          # demo users — dev/staging only
php artisan serve
```

API: `http://localhost:8000`

## Important paths

| Path | Role |
| ---- | ---- |
| `app/Actions/` | Write use cases |
| `app/Domain/` | Domain DTOs / rules |
| `app/Services/` | Query services + Payment helpers |
| `app/Http/` | Controllers, FormRequests, Resources |
| `routes/api/v1/` | Versioned API modules |
| `storage/app/private/` | Gitignored operational / PII working files |
| `tests/` | PHPUnit |

## Commands

```powershell
php artisan test
vendor/bin/pint --test
php artisan route:list --path=api/v1
```

## Docs

- Monorepo overview: [`../README.md`](../README.md)
- Architecture: [`../ARCHITECTURE.md`](../ARCHITECTURE.md)
- API catalog: [`../API.md`](../API.md)
- Agent rules: [`AGENTS.md`](./AGENTS.md) and [`../AGENTS.md`](../AGENTS.md)
