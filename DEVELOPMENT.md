# Development Guide

Local setup for the Titip Kebaikan Reborn monorepo (Laravel API + Nuxt).

## Prerequisites

- PHP 8.4 (CI pin `8.4.27`) with required extensions listed in
  `backend/AGENTS.md` / `backend/composer.json`
- Composer
- Node.js aligned with CI (`24.22.1` recommended)
- npm

Dependency installation and updates are intentional. Do not commit `.env`,
`vendor/`, `node_modules/`, or build output.

## Backend setup

From `backend/`:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

API default: `http://localhost:8000`

Configure `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS` for the Nuxt
origin (`http://localhost:3000` / `http://127.0.0.1:3000`).

### Midtrans (Core API)

Set sandbox keys in `.env` when exercising payments:

```text
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
```

Never commit real keys. Server key stays on the backend only.

### Private storage

Operational / people-sensitive files belong only under:

```text
backend/storage/app/private/
```

Never force-add that path to git. See root `AGENTS.md` → Keep It Out of Git.

### Timezone

Prefer `Asia/Jakarta` for product date/time behavior. Keep backend and
frontend aligned when changing timezone configuration.

### Demo seeders

`DatabaseSeeder` uses fictional `Sample…` data and refuses `production`.

## Frontend setup

From `frontend/`:

```powershell
npm install
Copy-Item .env.example .env
npm run dev
```

Frontend default: `http://localhost:3000`

`NUXT_PUBLIC_API_BASE_URL` defaults to `http://localhost:8000/api/v1`.

Optional public Midtrans client key (card tokenization only, not Snap):

```text
NUXT_PUBLIC_MIDTRANS_CLIENT_KEY=
```

## Validation

### Backend

```powershell
Set-Location backend
php artisan test
vendor/bin/pint --test
php artisan route:list --path=api/v1
```

### Frontend

```powershell
Set-Location frontend
npm run typecheck
npm run lint
npm run test
npm run test:e2e
npm run build
```

### Repo guards

```powershell
bash scripts/check-sensitive-paths.sh
```

## CI

`.github/workflows/ci.yml` runs:

1. Sensitive-data checks (path blocklist + gitleaks)
2. Backend: PHPUnit + Pint
3. Frontend: lint, typecheck, Vitest, browser E2E, production build

Deploy/Docker workflows are not part of this repo yet.

## Related

- [ARCHITECTURE.md](./ARCHITECTURE.md)
- [API.md](./API.md)
- [AGENTS.md](./AGENTS.md)
- [docs/optional-dependencies.md](./docs/optional-dependencies.md)
