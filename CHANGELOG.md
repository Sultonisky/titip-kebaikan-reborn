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
