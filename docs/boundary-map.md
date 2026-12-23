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
| Content    | Public pages, stories, FAQ, sponsorship programs            | `/api/v1/content/...`              |
| Media      | Upload metadata; binaries in private/object storage        | `/api/v1/media/...`                |
| Dashboard  | Operator summaries / reporting reads                       | `/api/v1/dashboard/...`            |
| Audit      | Append-only mutation and authentication events             | `/api/v1/audit-logs/...`           |

Prefixes are targets for greenfield growth. Freeze contracts once clients ship;
do not rename casually.

Legacy domain mapping (Program → Campaign, Donator → Donor, Midtrans webhook,
LPYA deferred, …) is documented in
[`legacy-refine.md`](./legacy-refine.md).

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
| Operator dashboard shell| `app/layouts/dashboard.vue` |
| Dashboard helpers       | `app/components/dashboard/` |
| Reusable UI             | `app/components/`           |
| Shared client state     | `app/stores/`               |
| HTTP / API access       | `app/services/`             |
| Shared types            | `app/types/`                |
| UX-only route gates     | `app/middleware/`           |

Operator UI conventions (shell, list/search/tabs/table/pagination, users as
template): [`dashboard-ui.md`](./dashboard-ui.md).

## Cross-context rules

- Do not duplicate another context's business rules.
- Controllers and Resources are not coordination hubs for multi-context writes;
  use an Action that explicitly orchestrates.
- Campaign is the Reborn name for legacy Program.
- Successful donations are the only source of campaign collected amount.
- Manual donation entry from the dashboard is forbidden.
- Operational, disbursed, and volunteer values require per-user permission and
  a separate ledger entry.
- Financial totals must be derived dynamically from authoritative donation and
  ledger data.
- Force-delete is disabled; sensitive and historical data is retained.
- Reborn roles are `super_admin`, `admin`, and `user`; permissions are assigned
  per user, not inherited from role.
- Kotak Amal is a Campaign subtype (`kotak_amal`); its dedicated operator CRUD is
  implemented, while public Kotak Amal pages remain deferred.
- LPYA is a later PII-sensitive context with permissions and private storage.
- Qurban is out of scope for now.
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
- Legacy refine map: [`legacy-refine.md`](./legacy-refine.md)
- Optional package backlog: [`optional-dependencies.md`](./optional-dependencies.md)
