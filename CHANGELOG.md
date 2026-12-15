# Changelog

All notable changes to this project are documented here.

## Unreleased

- Initial monorepo scaffold: Laravel 13 API (`backend/`) + Nuxt 4 (`frontend/`).
- Added keep-it-out-of-git skills, sensitive-path guard, gitleaks, and CI
  (`sensitive-data`, backend, frontend) — no deploy/Docker yet.
- Added agent instructions (`AGENTS.md`, backend/frontend nested guides) and
  modular-monolith ADR + boundary map.
- Backend foundations: Sanctum, Spatie Permission, Activitylog, Maatwebsite
  Excel, Midtrans Core API configurator, `/api/v1/health` + `/api/v1/auth/user`.
- Frontend foundations: Pinia, VueUse, Zod, API client scaffold, Vitest unit
  tests.
- Standardized PHP on `^8.4` (CI `8.4.27`) with explicit required extensions.
- Added project documentation: README, ARCHITECTURE, API, DEVELOPMENT,
  PROJECT, SECURITY, CHANGELOG.
- Added `docs/legacy-refine.md` — inventory and port plan from legacy
  `Titip-Kebaikan` (Laravel/Blade/Livewire) into the API + Nuxt reborn stack.
- Added `docs/legacy-port-audit.md`, `docs/legacy-e2e-audit.md`, and
  `docs/implementation-progress.md` for legacy mapping, final product decisions,
  and staged implementation tracking.
- Implemented the initial Identity phase: cookie login/logout/session,
  Super Admin/Admin/User roles, direct user permissions, user soft-delete/restore,
  and a Nuxt login/auth shell.
- Implemented the Campaign operator slice: category and campaign models, operator
  CRUD/status/featured/reactivate API, append-only ledger with linked reversals,
  Nuxt campaign management and detail pages, E2E browser tests, and campaign API
  tests.
- Separated `CategorySeeder` from `DatabaseSeeder` so reference data can be
  seeded safely in any environment; demo seeder remains dev/staging-only.
- Implemented the Donor and Donation operator slice: immutable donor/donation
  models (no soft-delete), status machine (pending/completed/failed/expired),
  one-time and monthly type support, operator list/detail API with
  permission-gated filters, and Nuxt dashboard pages for donations (status +
  type filter tabs) and donors (search + donation count).
