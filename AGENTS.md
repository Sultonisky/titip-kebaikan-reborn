# Titip Kebaikan Reborn — Agent Instructions

These are the repository-wide rules for the Titip Kebaikan Reborn monorepo.
They apply to every change unless a more specific instruction file overrides
them. Before changing code, read this file and the nearest nested instructions:

- Backend: `backend/AGENTS.md`
- Frontend: `frontend/AGENTS.md`
- Boundary map: `docs/boundary-map.md`
- Dashboard UI conventions: `docs/dashboard-ui.md` (operator shell + list screens)
- Legacy refine map: `docs/legacy-refine.md` (port from old Titip Kebaikan)

Skills for sensitive data live under `.agents/skills/` (and `.cursor/skills/`).
Read them when touching dumps, seeders, credentials, or CI path guards.

## Repository scope

```text
titip-kebaikan-reborn/
├── backend/     # Laravel 13 API, PHP 8.4 (business authority)
├── frontend/    # Nuxt 4 (Vue 3) public + dashboard UI
├── docs/        # ADR, boundary map, package backlog
├── scripts/     # Repo guards (sensitive-path check)
├── .agents/     # Agent skills (keep-it-out-of-git pack)
├── .github/     # CI, Copilot, PR template
├── README.md / ARCHITECTURE.md / API.md / DEVELOPMENT.md / …
└── AGENTS.md    # Monorepo-wide instructions
```

Human-oriented docs: see root [`README.md`](README.md) → Documentation table
and [`docs/README.md`](docs/README.md).

This is one product with two applications in one deploy unit:

- **Laravel** is the source of server-side business rules, validation,
  authorization, persistence, and `/api/v1` contracts.
- **Nuxt** is an API client (SSR/SPA as configured). It must not silently
  replace backend validation, permission checks, or authentication decisions.

User-facing copy defaults to **Indonesian** unless an existing string or
third-party constraint requires otherwise. Keep backend and frontend
date/time behavior aligned to `Asia/Jakarta`.

## Locked architecture

```text
Nuxt 4 (Vue 3 + TypeScript + Nuxt UI + Tailwind + Pinia)
            │
            │ REST / JSON  (/api/v1)
            ▼
      Laravel 13 API
      ├── Authentication (Sanctum)
      ├── Authorization / RBAC (spatie/laravel-permission)
      ├── Actions / Domain / Services
      ├── Validation / Transactions
      └── Audit (spatie/laravel-activitylog)
            │
            ▼
      PostgreSQL (system of record)
            │
            ▼
      Redis (cache / queue / locks / rate limit)
```

Do **not** introduce without an explicit architectural decision:

- Blade as the primary product UI
- Inertia / Livewire as the main app shell
- Business rules inside Nuxt pages/components
- A second backend for ordinary domain logic
- Microservices split without approval

## General working principles

- Make precise, complete, and focused changes.
- Inspect nearby code and existing patterns before adding abstractions.
- Preserve behavior and public contracts unless the task explicitly changes them.
- Prefer a small coherent change over a broad rewrite.
- Keep responsibilities in the correct layer; do not move business logic into
  transport or presentation code for convenience.
- Surface errors explicitly. Do not add broad catches, silent defaults,
  success-shaped fallbacks, or invalid-input shortcuts.
- Do not run `composer install|update|require` or `npm install|update` unless
  the user explicitly asks.
- Do not commit secrets, local env files, generated build output, dependency
  caches, or unrelated formatting churn.

## Backend and frontend boundaries

### Backend owns

- Authentication, authorization, roles, permissions, and session behavior.
- Validation of all API input.
- Domain rules, persistence, transactions, and data integrity.
- Stable JSON response contracts under `/api/v1`.

Write use cases → `backend/app/Actions`.  
Domain rules / DTOs → `backend/app/Domain`.  
Read/query logic → `backend/app/Services`.  
API serialization → `backend/app/Http/Resources`.

### Frontend owns

- Route/page composition and presentation state.
- Typed API client calls and shared client state.
- Loading, empty, validation, and error UX.
- Client-side convenience validation only (never final authority).
- Operator dashboard chrome and list UX per `docs/dashboard-ui.md`
  (users screen is the reference: search, filter tabs, table, pagination,
  status/soft-delete actions, modals).

HTTP access → `frontend/app/services` (or composables that wrap services).  
Shared state → Pinia stores under `frontend/app/stores`.  
Screens → `frontend/app/pages` (+ feature components).  
Dashboard shell → `frontend/app/layouts/dashboard.vue` +
`frontend/app/components/dashboard/*`.

## API contract workflow

Treat response shape, request payloads, auth flow, and HTTP status behavior as
a shared contract.

When changing an API contract:

1. Update every affected backend route, FormRequest, Action/Service, Resource,
   and feature test.
2. Update the matching frontend service, type, store/composable, and page UX.
3. Keep versioning under `/api/v1` unless a new API version is explicitly
   requested.
4. Cover success, validation, authorization, and important failure paths.
5. Run validation in both apps.

Do not treat a hidden button as authorization. Do not rename response keys to
satisfy one component without checking all consumers.

## Authentication and security

- Prefer cookie-based Laravel Sanctum for first-party Nuxt (same-site / CSRF).
- Never store passwords, PINs, session credentials, or tokens in browser
  storage, URLs, logs, or API Resources.
- Do not weaken throttling, validation, route middleware, or permission checks.
- Keep `.env` files local; never copy live values into source, tests, or docs.
- Treat all user-provided data as untrusted at API and UI boundaries.

<!-- keep-it-out-of-git:start -->
## Keep It Out of Git

People data and secrets do not belong in git. Demo seeders/fixtures may stay in
git only when fictional and environment-guarded.

### Private storage (not git)

- **This repo uses:** `backend/storage/app/private/` (imports, donor/donation dumps, payment/ops working files). Optional machine-local `bak/` outside the repo.
- Never force-add gitignored private storage
- Real dumps/imports stay local; use anonymized `Sample…` / `Test…` / Faker in tests

### Never commit

- Spreadsheets/dumps with real donor, beneficiary, volunteer, or staff PII
- Payment exports, bank statements, or gateway settlement files with real people
- `.env*`, private keys, payment gateway secrets, tokens
- SSH / VPS / deploy key pairs (`id_ed25519`, `.pub`, `.ssh/`) — use GitHub
  Actions secrets / local SSH agent only (no “public key only” exception)
- `bak/`, DB dumps, deploy-log dumps with secrets or PII
- Hard-coded real names, emails, phones, NIKs, passwords, or PINs

### Allowed in git (reference / anonymized only)

- `.env.example` (no real secrets)
- Anonymized tests/factories/seeders under `backend/tests` (and frontend tests)
- Public marketing copy and non-PII reference masters

### Guards

- Path check: `bash scripts/check-sensitive-paths.sh` (Git Bash/WSL on Windows)
- Secret scan: gitleaks (see `gitleaks.toml` / CI) when present
- CI job `sensitive-data` in `.github/workflows/ci.yml`
- Never commit SSH/VPS/deploy keys (`id_ed25519`, `.pub`, `.ssh/`) — use Actions secrets
- **Agents must skip** user-private keys: do not search, open, or print
  `id_ed25519` / `.pub` / `.ssh/` / live `.env` / cloud cred JSON. Point to
  Actions secret **names** only — never ask the user to paste private key material
- Skills: `.agents/skills/` (optional `.cursor/skills/`)

### Safe demo data

- Seeders/factories/fixtures: fictional only (`Sample…` / `Test…` / Faker)
- Demo seeders must refuse `production` unless there is a documented bootstrap exception
- Bootstrap passwords from env/config — never hardcode live secrets
- Prefer `TST…` / `@example.com` identities in fixtures

### Logging / history

- Never log passwords, PINs, tokens, full payment payloads, or raw identity dumps
- If secrets or people data were committed: rotate, remove from the tree, and stop.
  Do not rewrite git history or force-push unless the user explicitly requests it.

Skill details: `.agents/skills/*/SKILL.md` and `templates.md`.
<!-- keep-it-out-of-git:end -->

## Bounded contexts (modular monolith)

The backend is a modular monolith. A context is a **code and responsibility
boundary** inside one Laravel app — not a separately deployed service. Keep
each use case with the context that owns it; coordinate across contexts
explicitly (do not duplicate rules in controllers or Resources).

Starter contexts for Titip Kebaikan (evolve with product decisions):

| Context    | Owns                                                              |
| ---------- | ----------------------------------------------------------------- |
| Auth       | Login/logout, sessions, Sanctum, password/PIN flows               |
| User       | Super Admin/Admin/User accounts, roles, permissions per user      |
| Campaign   | Program / kampanye kebaikan, goals, publish lifecycle             |
| Donation   | Donasi records, status, allocation to campaigns                   |
| Donor      | Donatur profiles and contact preferences (PII-sensitive)          |
| Payment    | Midtrans Core API (not Snap), webhooks, settlement (Laravel decides) |
| Content    | Public pages, stories, FAQ, landing content                       |
| Media      | Uploaded assets metadata; binaries in private/object storage      |
| Dashboard  | Operator summaries and reporting reads                            |
| Audit      | Append-only mutation/auth event log                               |

See `docs/boundary-map.md` for layer placement and route ownership.

## Validation checklist

Use the narrowest relevant checks, then broaden when shared code changes.

### Backend (`backend/`)

```powershell
php artisan test
vendor/bin/pint --test
php artisan route:list --path=api/v1
```

### Frontend (`frontend/`)

```powershell
npm run typecheck
npm run lint
npm run test
npm run test:e2e
npm run build
```

### Repo guards (root)

```powershell
bash scripts/check-sensitive-paths.sh
```

GitHub Actions CI (`.github/workflows/ci.yml`) runs sensitive-data guards,
backend PHPUnit/Pint, and frontend lint/typecheck/test/build. No deploy or
Docker jobs in this workflow.

Optional later packages: `docs/optional-dependencies.md`.

## Completion checklist

Before reporting completion:

1. Confirm the implementation matches the requested behavior.
2. Read the final diff and drop unrelated changes.
3. Run the narrowest relevant validation commands.
4. Confirm API consumers were updated for contract changes.
5. Confirm no secrets, generated artifacts, or real people-data files / hard-coded PII were added.
6. Confirm new or changed tests/seeders use anonymized fixtures only.

## Last updated

2026-12-14 — Initial monorepo AGENTS: bounded contexts, Laravel API + Nuxt boundaries, keep-it-out-of-git wiring.
