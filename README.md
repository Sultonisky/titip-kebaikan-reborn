<h1 align="center">Titip Kebaikan Reborn</h1>

<p align="center">
  Platform kebaikan / fundraising — kampanye, donasi, dan dashboard operator.
</p>

> **Proprietary**
> This repository is application source for Titip Kebaikan Reborn and is
> **not an open-source project**.

---

## Purpose

Titip Kebaikan Reborn supports:

- Public campaign / program kebaikan surfaces
- Donation flows with Midtrans **Core API** payment facts
- Operator dashboard for campaigns, donors, and donations
- Authentication, RBAC, validation, and audit enforced by the Laravel API
- Sensitive operational data kept out of git (private local storage)

---

## Project status

- Applications: Laravel 13 API + Nuxt 4 (Vue 3)
- PHP: 8.4.27 (requirement `^8.4`)
- Node.js: CI pin `24.22.1`
- Authentication: Sanctum SPA cookies (first-party Nuxt)
- API: versioned REST JSON under `/api/v1`
- Local database: SQLite by default; PostgreSQL preferred for shared/staging
- Payments: Midtrans Core API (not Snap)
- Deployment: CI only for now (no Docker/deploy workflow yet)
- License: Proprietary; not open source

---

## Application areas

### Public

- Landing and campaign browse (Nuxt pages)
- Donate / payment UX driven by API + Midtrans Core API facts

### Operator dashboard

- Campaign and donation operations (as features land)
- User / role / permission management
- Audit and reporting reads

### Platform

- Sanctum session auth
- Spatie permissions
- Activity log / audit trail
- Excel import/export tooling when needed

---

# Architecture

## System architecture

The system uses a **Nuxt 4 → Laravel 13 API → relational database**
architecture. Local development defaults to SQLite; shared environments should
prefer PostgreSQL. Redis is planned for cache/queue/locks.

```mermaid
flowchart LR
    User["Donor / Operator"]

    subgraph Frontend["Frontend"]
        Nuxt["Nuxt 4 (Vue 3)"]
    end

    subgraph Backend["Backend"]
        Laravel["Laravel 13 API"]
        Auth["Authentication<br/>& RBAC"]
        Validation["Validation"]
        Domain["Actions / Domain<br/>/ Query Services"]
        Audit["Audit Logging"]
    end

    DB[("SQLite locally<br/>PostgreSQL preferred")]
    Midtrans["Midtrans Core API"]

    User --> Nuxt
    Nuxt -->|"REST / JSON<br/>/api/v1"| Laravel
    Laravel --> Auth
    Laravel --> Validation
    Laravel --> Domain
    Laravel --> Audit
    Domain --> DB
    Audit --> DB
    Domain -->|"Payment facts"| Midtrans
    Midtrans -->|"Webhooks / status"| Domain
```

### Architecture responsibilities

| Layer   | Responsibility                                                                 |
| ------- | ------------------------------------------------------------------------------ |
| Nuxt    | UI, UX, client state, API consumption, UX-only route gates                     |
| Laravel | Authentication, authorization, validation, business rules, transactions, audit |
| Database| Primary system of record                                                       |
| Midtrans| Payment gateway facts — not final business authority                           |

### Important rule

**Laravel is the final authority.**

Frontend validation is UX only. Midtrans returns facts; Laravel Actions decide
donation/payment outcomes.

---

## Technology stack

| Technology                | Role                                 |
| ------------------------- | ------------------------------------ |
| Laravel 13                | API framework and business authority |
| PHP 8.4.27                | Backend runtime                      |
| Laravel Sanctum           | First-party cookie authentication    |
| Spatie Permission         | Roles and permissions                |
| Spatie Activitylog        | Audit trail                          |
| Maatwebsite Excel         | Spreadsheet import/export            |
| Midtrans PHP SDK          | Core API payments                    |
| Nuxt 4 + Vue 3 + TS       | Frontend                             |
| Nuxt UI 4 + Tailwind CSS 4| UI system                            |
| Pinia / VueUse / Zod      | State, utilities, form schemas       |
| SQLite / PostgreSQL       | Local / shared relational database   |
| PHPUnit / Pint            | Backend tests / formatting           |
| Vitest / Playwright       | Frontend unit / browser E2E tests    |

---

## Repository structure

```text
titip-kebaikan-reborn/
├── .github/
│   ├── workflows/ci.yml           # Sensitive-data, backend, frontend CI
│   └── pull_request_template.md
├── backend/                       # Laravel 13 API
│   ├── app/Actions/               # Write use cases (as features land)
│   ├── app/Domain/                # Domain DTOs and rules
│   ├── app/Http/                  # Controllers, requests, resources
│   ├── app/Services/              # Read/query + Payment helpers
│   ├── database/                  # Migrations, factories, seeders
│   ├── routes/api/v1/             # API route modules
│   ├── storage/app/private/       # Local-only sensitive working files
│   └── tests/
├── frontend/                      # Nuxt 4 app
│   ├── app/pages/
│   ├── app/components/
│   ├── app/services/
│   ├── app/stores/
│   └── test/unit/
├── docs/                          # ADR, boundary map, backlog
├── scripts/
│   └── check-sensitive-paths.sh
├── AGENTS.md
├── ARCHITECTURE.md
├── API.md
├── DEVELOPMENT.md
├── PROJECT.md
├── SECURITY.md
├── CHANGELOG.md
├── LICENSE
└── README.md
```

> `.env` files, `vendor/`, `node_modules/`, build output, and
> `backend/storage/app/private/` must never be committed.

---

## Requirements

- PHP 8.4.27 (or compatible `^8.4`) with required extensions
- Composer
- Node.js `24.22.1` recommended (CI pin)
- npm
- SQLite for default local backend, or PostgreSQL if configured

---

## Local setup

### Backend

```powershell
Set-Location backend
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

API default: `http://localhost:8000`

Configure `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS` for the Nuxt
origin.

### Frontend

```powershell
Set-Location frontend
npm install
Copy-Item .env.example .env
npm run dev
```

Frontend default: `http://localhost:3000`  
`NUXT_PUBLIC_API_BASE_URL` defaults to `http://localhost:8000/api/v1`.

See [DEVELOPMENT.md](DEVELOPMENT.md) for Midtrans, private storage, and
validation commands.

---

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

Root sensitive-path guard:

```powershell
bash scripts/check-sensitive-paths.sh
```

---

## CI

CI in `.github/workflows/ci.yml`:

1. Sensitive-data checks (path blocklist + gitleaks)
2. Backend: PHP 8.4.27, PHPUnit, Pint
3. Frontend: Node 24.22.1, lint / typecheck / Vitest / browser E2E / production build

Deploy/Docker workflows are not included yet.

---

# Scope & core rules

## 1. Laravel is the source of truth

Laravel owns authentication, authorization, validation, donation/payment
rules, and database transactions.

## 2. Nuxt is UI-only

Nuxt owns screens, client state, API calls, and UX-level validation. Hidden UI
is never authorization.

## 3. Stable API contract

Preserve `/api/v1` response shapes and authentication flows unless the task
explicitly changes the contract. Update backend and frontend together.

## 4. Sensitive data stays local

Never commit `.env`, credentials, Midtrans production keys, or real donor data.
Keep operational files under `backend/storage/app/private/`. Tests and seeders
must use fictional `Sample…` / `Test…` / Faker data only.

---

# Documentation

| Document | Purpose |
| -------- | ------- |
| [`ARCHITECTURE.md`](ARCHITECTURE.md) | Runtime architecture and layers |
| [`docs/adr/0001-modular-monolith.md`](docs/adr/0001-modular-monolith.md) | Modular monolith ADR |
| [`docs/boundary-map.md`](docs/boundary-map.md) | Context ownership |
| [`docs/dashboard-ui.md`](docs/dashboard-ui.md) | Operator dashboard shell + list UI conventions |
| [`docs/legacy-refine.md`](docs/legacy-refine.md) | Refine map from legacy Titip Kebaikan |
| [`docs/optional-dependencies.md`](docs/optional-dependencies.md) | Package backlog |
| [`API.md`](API.md) | API contract and endpoint catalog |
| [`DEVELOPMENT.md`](DEVELOPMENT.md) | Local development guide |
| [`PROJECT.md`](PROJECT.md) | Technical project documentation |
| [`SECURITY.md`](SECURITY.md) | Security policy |
| [`LICENSE`](LICENSE) | Proprietary license terms |
| [`AGENTS.md`](AGENTS.md) | Agent and contribution rules |
| [`CHANGELOG.md`](CHANGELOG.md) | Project history |
| [`backend/README.md`](backend/README.md) | Backend notes |
| [`frontend/README.md`](frontend/README.md) | Frontend notes |
| [`docs/README.md`](docs/README.md) | Docs index |

---

# Author

**Mohammad Sultoni**

- GitHub: [Sultonisky](https://github.com/Sultonisky)

---

<p align="center">
  <i>Titip Kebaikan Reborn — kampanye, donasi, dan kebaikan yang terkelola</i>
</p>
