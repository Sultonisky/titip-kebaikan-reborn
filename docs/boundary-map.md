# Boundary map — Titip Kebaikan Reborn

This document records the intentional modular-monolith boundaries for the
Laravel API + Nuxt client. Update it when a product decision adds or splits a
context.

## Deploy unit

One monorepo, one product:

| App        | Path        | Role                                      |
| ---------- | ----------- | ----------------------------------------- |
| Backend    | `backend/`  | System of record, rules, `/api/v1`        |
| Frontend   | `frontend/` | Nuxt UI client (public + operator)        |

Not separately deployed microservices. Contexts are code boundaries.

## Context ownership

| Context    | Owns (domain)                                              | Typical API prefix (target)        |
| ---------- | ---------------------------------------------------------- | ---------------------------------- |
| Auth       | Sessions, Sanctum login/logout, credential changes         | `/api/v1/auth/...`                 |
| User       | Operator users, roles, permissions                         | `/api/v1/users/...`                |
| Campaign   | Program/kampanye kebaikan, goals, publish lifecycle        | `/api/v1/campaigns/...`            |
| Donation   | Donasi records, status, campaign allocation                | `/api/v1/donations/...`            |
| Donor      | Donatur profiles (PII)                                     | `/api/v1/donors/...`               |
| Payment    | Midtrans Core API intents, webhooks, settlement facts      | `/api/v1/payments/...` (+ webhooks)|
| Content    | Public pages, stories, FAQ                                 | `/api/v1/content/...`              |
| Media      | Upload metadata; binaries in private/object storage        | `/api/v1/media/...`                |
| Dashboard  | Operator summaries / reporting reads                       | `/api/v1/dashboard/...`            |
| Audit      | Append-only mutation and authentication events             | `/api/v1/audit-logs/...`           |

Prefixes are targets for greenfield growth. Freeze contracts once clients ship;
do not rename casually.

## Layer placement (backend)

| Concern              | Location                         |
| -------------------- | -------------------------------- |
| HTTP adapter         | `app/Http/Controllers/Api/V1/`   |
| Input validation     | `app/Http/Requests/{Feature}/`   |
| Write use case       | `app/Actions/{Feature}/`         |
| Domain rule / DTO    | `app/Domain/{Feature}/`          |
| Read/query           | `app/Services/{Feature}/`        |
| JSON contract        | `app/Http/Resources/{Feature}/`  |
| Persistence          | `app/Models/`                    |

## Frontend placement (Nuxt)

| Concern                 | Location                    |
| ----------------------- | --------------------------- |
| Routes / screens        | `app/pages/`                |
| Reusable UI             | `app/components/`           |
| Shared client state     | `app/stores/`               |
| HTTP / API access       | `app/services/`             |
| Shared types            | `app/types/`                |
| UX-only route gates     | `app/middleware/`           |

## Cross-context rules

- Do not duplicate another context's business rules.
- Controllers and Resources are not coordination hubs for multi-context writes;
  use an Action that explicitly orchestrates.
- Payment gateways return **facts**; Laravel Actions decide donation/payment
  business outcomes. Midtrans integration is **Core API** (`Midtrans\CoreApi`),
  not Snap UI / Snap.js, unless product explicitly changes that.
- Donor PII stays out of git; operational dumps go to
  `backend/storage/app/private/` only.

## Related docs

- Docs index: [`README.md`](./README.md)
- ADR: [`adr/0001-modular-monolith.md`](./adr/0001-modular-monolith.md)
- Architecture: [`../ARCHITECTURE.md`](../ARCHITECTURE.md)
- API: [`../API.md`](../API.md)
- Root agent rules: [`../AGENTS.md`](../AGENTS.md)
- Backend agent rules: [`../backend/AGENTS.md`](../backend/AGENTS.md)
- Frontend agent rules: [`../frontend/AGENTS.md`](../frontend/AGENTS.md)
- Optional package backlog: [`optional-dependencies.md`](./optional-dependencies.md)
