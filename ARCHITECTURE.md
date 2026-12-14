# Architecture

## Overview

This monorepo (`titip-kebaikan-reborn`) has two applications that form one
product:

```text
backend/   Laravel 13 API, PHP 8.4
frontend/  Nuxt 4 (Vue 3), TypeScript
```

The backend owns authentication, authorization, validation, business rules,
database persistence, and the versioned API contract. The frontend consumes
that contract and owns screen composition, client state, and user feedback.

Platform decisions live in
[docs/adr/0001-modular-monolith.md](./docs/adr/0001-modular-monolith.md).
Boundary ownership is in [docs/boundary-map.md](./docs/boundary-map.md).

## System diagram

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

    DB[("SQLite locally<br/>PostgreSQL preferred shared/staging")]
    Redis[("Redis — cache / queue / locks")]
    Midtrans["Midtrans Core API"]

    User --> Nuxt
    Nuxt -->|"REST / JSON<br/>/api/v1"| Laravel
    Laravel --> Auth
    Laravel --> Validation
    Laravel --> Domain
    Laravel --> Audit
    Domain --> DB
    Audit --> DB
    Domain --> Redis
    Domain -->|"Payment facts"| Midtrans
    Midtrans -->|"Webhooks / status"| Domain
```

### Architecture responsibilities

| Layer    | Responsibility                                                                 |
| -------- | ------------------------------------------------------------------------------ |
| Nuxt     | UI, UX, client state, API consumption, route middleware for UX only            |
| Laravel  | Authentication, authorization, validation, business rules, transactions, audit |
| Database | Primary system of record                                                       |
| Redis    | Cache, queue, locks, rate limit (when enabled)                                 |
| Midtrans | Payment gateway facts (Core API) — not final business authority                |

### Important rule

**Laravel is the final authority.**

The frontend may perform client-side validation for better UX, but it must never
be trusted for business decisions or authorization. Midtrans returns payment
facts; Laravel Actions decide donation/payment outcomes.

## Backend bounded contexts

Modular monolith contexts (see [docs/boundary-map.md](./docs/boundary-map.md)):

- **Auth** — Sanctum sessions, login/logout, credential changes
- **User** — Super Admin/Admin/User accounts, roles, and permissions per user
- **Campaign** — program/kampanye kebaikan
- **Donation** — donasi lifecycle and allocation
- **Donor** — donatur profiles (PII-sensitive)
- **Payment** — Midtrans Core API intents, webhooks, settlement facts
- **Content** — public pages, stories, FAQ
- **Media** — upload metadata; binaries in private/object storage
- **Dashboard** — operator summaries
- **Audit** — append-only mutation and auth events

## Backend layers

```text
backend/app/
├── Actions/                  # Write use cases
├── Domain/                   # DTOs and domain coordination rules
├── Enums/
├── Http/
│   ├── Controllers/Api/V1/   # Thin HTTP adapters by feature
│   ├── Requests/             # Input validation by feature
│   └── Resources/            # JSON response serialization
├── Models/
├── Observers/
├── Services/                 # Read/query services + Payment helpers
└── Providers/
```

Request flow:

```text
Route
  -> middleware/auth/permission
  -> Form Request
  -> Controller
  -> Action or Query Service
  -> Domain/Model
  -> Resource
  -> JSON response
```

Controllers coordinate HTTP only. Actions own command orchestration and
transactions. Query Services own reusable reads. Domain code must not depend on
HTTP classes.

## Frontend layout (Nuxt)

```text
frontend/app/
├── pages/          # File-based routes
├── components/     # Reusable UI
├── services/       # HTTP / API access
├── stores/         # Pinia shared state
├── types/          # Shared API/domain types
├── middleware/     # UX-only gates
└── utils/          # Small helpers (e.g. Zod schemas)
```

## Related docs

- [API.md](./API.md) — endpoint catalog
- [DEVELOPMENT.md](./DEVELOPMENT.md) — local setup
- [PROJECT.md](./PROJECT.md) — technical project summary
- [docs/optional-dependencies.md](./docs/optional-dependencies.md) — backlog packages
