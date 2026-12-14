# ADR 0001: Modular monolith (Laravel API + Nuxt)

## Status

Accepted

## Context

Titip Kebaikan Reborn is greenfield. The product needs a public fundraising /
donation experience and an operator dashboard, with payment facts from Midtrans
Core API. We want one deployable product without mid-project rewrites into
microservices.

## Decision

Ship **one modular monolith** in this monorepo:

- One Laravel 13 API (`backend/`), one Nuxt 4 client (`frontend/`), one primary
  database, one CI pipeline.
- Bounded contexts (Auth, User, Campaign, Donation, Donor, Payment, Content,
  Media, Dashboard, Audit) are **code boundaries**, not separate services.
- API is versioned under `/api/v1`.
- Nuxt is an API client (public + operator UX). Laravel owns validation,
  authorization, domain rules, and persistence.
- Payments use Midtrans **Core API** (not Snap). Gateway returns facts;
  Laravel Actions decide business outcomes.
- Deploy/Docker packaging is deferred; CI covers quality gates only for now.
- Independent services or a second backend are deferred until release cycles
  or scale requirements truly diverge.

## Consequences

- Feature folders and route modules stay readable as the product grows.
- Hotfixes ship the whole monorepo; use feature flags / permissions for soft
  launches when needed.
- Cross-context writes must be explicit Actions, not controller spaghetti.
- When deploy is introduced later, prefer one app unit unless ADR revises this.

## Related

- [docs/boundary-map.md](../boundary-map.md)
- [ARCHITECTURE.md](../../ARCHITECTURE.md)
- [AGENTS.md](../../AGENTS.md)
