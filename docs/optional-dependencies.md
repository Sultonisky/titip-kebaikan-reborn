# Optional dependencies (backlog)

Packages **already installed** for Titip Kebaikan Reborn are listed in
`backend/composer.json` and `frontend/package.json`. This file is a
**hold-for-later** list — install only when a concrete feature needs them.

Do not add these “just in case.” Prefer native Laravel / Nuxt features first.

## Already installed (reference)

| Stack | Package | Role |
| ----- | ------- | ---- |
| BE | `laravel/sanctum` | Cookie/CSRF auth for Nuxt |
| BE | `spatie/laravel-permission` | RBAC |
| BE | `spatie/laravel-activitylog` | Audit trail |
| BE | `maatwebsite/excel` (+ `phpoffice/phpspreadsheet`) | Import/export |
| BE | `midtrans/midtrans-php` | Midtrans **Core API** (not Snap) |
| BE (dev) | `laravel/boost` | Agent guidelines / MCP / skills |
| FE | `@pinia/nuxt`, `zod`, `@vueuse/nuxt` | State, schemas, utilities |
| FE (dev) | `vitest`, `@nuxt/test-utils`, `@vue/test-utils`, `happy-dom` | Unit / Nuxt tests |

## Backend — consider later

| Package | When you might need it |
| ------- | ---------------------- |
| `predis/predis` (or `phpredis` ext) | Redis cache / queue / locks / rate limit in shared env |
| `laravel/horizon` | Heavy queues (webhooks, settlement, mail) need a dashboard |
| `laravel/telescope` (local only) | Deep request/query debugging — never enable in production casually |
| `intervention/image` or Spatie media | Image resize/optimize for campaign covers |
| `spatie/laravel-medialibrary` | Rich media attachments on campaigns/stories |
| `spatie/laravel-backup` | Scheduled DB/file backups |
| `spatie/laravel-webhook-client` | Extra webhook inbox if Midtrans flow grows complex |
| `aliziodev/laravel-midtrans` | Alternative Laravel wrapper (events/dedupe) if custom Midtrans wiring becomes costly — evaluate vs official SDK |
| Xendit / other PSP SDKs | Only if product adds a second payment provider |
| `barryvdh/laravel-dompdf` or `spatie/laravel-pdf` | Donation receipts / SK PDF export |
| `laravel/scout` + Meilisearch/Typesense | Full-text search across campaigns/content |
| `inertiajs/inertia-laravel` | **Do not** — architecture locks Nuxt as the UI client |

## Frontend — consider later

| Package | When you might need it |
| ------- | ---------------------- |
| `@playwright/test` | E2E donate / login / operator flows |
| `@vitest/coverage-v8` | Coverage reports in CI |
| `axios` | Only if you abandon `$fetch`/ofetch for an Axios-based API client |
| `date-fns` or `dayjs` | Heavy date math beyond Midtrans/campaign windows |
| `@internationalized/date` | Complex calendar / period pickers (Nuxt UI may already cover) |
| Chart lib (`@unovis/vue`, Chart.js, etc.) | Operator dashboard charts |
| `@tiptap/*` or Nuxt content editor | Rich CMS story editing |
| `nuxt-og-image` / SEO kits | Social cards for campaign landing |
| PWA module | Installable public app — product decision first |
| Leaflet / MapLibre | **Unlikely** unless geo fundraising appears |

## Infra / ops (not Composer/npm by default)

| Need | Prefer |
| ---- | ------ |
| Object storage | S3-compatible disk via Laravel `filesystems` + env |
| Queue workers | Redis + `php artisan queue:work` / Horizon later |
| Secret scanning | Already: `gitleaks.toml` + CI `sensitive-data` |
| Deploy/Docker | Deferred — CI only for now |

## Decision rule

1. Is the feature scheduled this sprint?
2. Does Laravel/Nuxt/Spatie already cover it?
3. If yes to (1) and no to (2), add the dependency with lockfile + AGENTS note.

Update this file when something moves from backlog → installed.
