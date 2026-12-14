# Titip Kebaikan Reborn — Technical Project Documentation

## Project information

- **Project name:** Titip Kebaikan Reborn
- **Applications:** Laravel API (`backend/`) and Nuxt client (`frontend/`)
- **Frameworks:** Laravel 13 and Nuxt 4 (Vue 3)
- **Runtime:** PHP 8.4 and Node.js 24.x (CI pins `8.4.27` / `24.22.1`)
- **Purpose:** Fundraising / kebaikan platform — public campaigns & donations
  plus an operator dashboard, with Midtrans Core API for payments

This repository is one deployable monorepo. The Laravel API is authoritative
for authentication, authorization, validation, business rules, and
persistence. The Nuxt app is a client of the versioned API.

## Technology stack

### Backend

- Laravel 13 and PHP 8.4
- Versioned REST/JSON API under `/api/v1`
- Laravel Sanctum SPA cookie authentication
- Spatie Laravel Permission (RBAC)
- Spatie Laravel Activitylog (audit trail)
- Maatwebsite Excel / PhpSpreadsheet (import/export)
- Midtrans PHP SDK (Core API, not Snap)
- SQLite for default local setup; PostgreSQL preferred for shared/staging

### Frontend

- Nuxt 4, Vue 3, TypeScript
- Nuxt UI 4 + Tailwind CSS 4
- Pinia, VueUse, Zod
- `$fetch` / ofetch API client
- Vitest + `@nuxt/test-utils`

### Delivery and quality

- GitHub Actions CI (sensitive-data, backend, frontend)
- PHPUnit and Laravel Pint
- Sensitive-path checks and gitleaks
- Deploy/Docker deferred

## Product areas (target)

| Area       | Description                                      |
| ---------- | ------------------------------------------------ |
| Public     | Campaign browse, donate flows, content/stories   |
| Operator   | Campaign ops, donors, donations, dashboard       |
| Payments   | Midtrans Core API charge / status / webhooks     |
| Platform   | Users, roles/permissions, audit                  |

Exact UX and entity models evolve with product decisions; keep
[docs/boundary-map.md](docs/boundary-map.md) current.

## System boundaries

- Laravel owns authentication, authorization, request validation, business
  decisions, database transactions, and audit recording.
- Nuxt owns screens, client state, API calls, and UX-level validation.
- Midtrans returns payment **facts**; Laravel decides donation outcomes.
- Hidden UI is never authorization.

## Sensitive data

- Never commit `.env`, credentials, Midtrans production keys, or real donor
  dumps.
- Keep operational files under `backend/storage/app/private/`.
- Tests and seeders use fictional `Sample…` / `Test…` / Faker data only.

## Documentation map

| Document | Purpose |
| -------- | ------- |
| [README.md](README.md) | Project overview |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Runtime architecture |
| [API.md](API.md) | API contract catalog |
| [DEVELOPMENT.md](DEVELOPMENT.md) | Local development |
| [SECURITY.md](SECURITY.md) | Security expectations |
| [CHANGELOG.md](CHANGELOG.md) | Project history |
| [AGENTS.md](AGENTS.md) | Agent / contribution rules |
| [docs/boundary-map.md](docs/boundary-map.md) | Context ownership |
| [docs/legacy-refine.md](docs/legacy-refine.md) | Refine map from legacy Titip Kebaikan |
| [docs/implementation-progress.md](docs/implementation-progress.md) | Implementation status and staged backlog |
| [docs/adr/0001-modular-monolith.md](docs/adr/0001-modular-monolith.md) | Architecture ADR |
| [docs/optional-dependencies.md](docs/optional-dependencies.md) | Package backlog |
