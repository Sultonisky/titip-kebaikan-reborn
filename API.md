# API Reference

Titip Kebaikan Reborn API. One Laravel app under `/api/v1`.

Route modules live in `backend/routes/api/v1/`:

| Module | File         | Notes                                      |
| ------ | ------------ | ------------------------------------------ |
| Shared | `shared.php` | Health + auth session (more routes follow) |

See [docs/boundary-map.md](docs/boundary-map.md) and
[docs/adr/0001-modular-monolith.md](docs/adr/0001-modular-monolith.md) for
planned context prefixes (`/campaigns`, `/donations`, `/payments`, …).

## Base URL

Local development:

```text
http://localhost:8000/api/v1
```

All endpoints below are relative to that base URL unless noted.

## Authentication

Operator/dashboard endpoints use Sanctum cookie authentication (first-party
Nuxt):

1. Request `GET /sanctum/csrf-cookie` (origin = API host, not `/api/v1`).
2. Sign in via `POST /auth/login`.
3. Keep the session cookie for subsequent requests.
4. Use `GET /auth/user` to restore the authenticated session.

For state-changing requests, send the decoded `XSRF-TOKEN` cookie in the
`X-XSRF-TOKEN` header. The shared Nuxt API client does this automatically.

Configure `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS` for the Nuxt
origin (default local `http://localhost:3000`).

Credentials are never returned in Resources. Do not store passwords, tokens,
or session values in browser storage.

## Endpoint catalog (current)

| Method | Path | Guard | Notes |
| ------ | ---- | ----- | ----- |
| GET | `/health` | Public | Liveness / version probe |
| POST | `/auth/login` | Public, throttled | First-party cookie login |
| POST | `/auth/logout` | `auth:sanctum` | End current session |
| GET | `/auth/user` | `auth:sanctum` | Current Super Admin/Admin/User session |
| GET | `/users` | `users.view` | Paginated users; optional search, `is_active`, and trashed filters |
| POST | `/users` | `users.create` | Create user and assign role/direct permissions |
| GET | `/users/permission-targets` | `users.permissions.view` | User choices for permission assignment; excludes Super Admin accounts |
| GET | `/users/{user}` | `users.view` | User detail |
| PUT | `/users/{user}` | `users.update` | Update user identity/role |
| PATCH | `/users/{user}/status` | `users.update` | Activate/deactivate account (`is_active`) |
| DELETE | `/users/{user}` | `users.delete` | Soft-delete user |
| POST | `/users/{id}/restore` | `users.restore` | Restore trashed user |
| GET | `/users/{user}/permissions` | `users.permissions.view` | Permission catalog/direct permissions |
| PUT | `/users/{user}/permissions` | `users.permissions.update` | Replace direct user permissions |
| GET | `/operator/campaign-categories` | `campaigns.view` | Active category choices for operator forms |
| GET | `/operator/campaigns` | `campaigns.view` | Paginated operator list; search, category, and status filters |
| POST | `/operator/campaigns` | `campaigns.create` | Create campaign and target financial record |
| GET | `/operator/campaigns/{campaign}` | `campaigns.view` | Operator campaign detail |
| GET | `/operator/campaigns/{campaign}/ledger` | `campaigns.ledger.view` | Paginated append-only financial ledger |
| POST | `/operator/campaigns/{campaign}/ledger` | `campaigns.ledger.create` | Append a positive financial ledger entry |
| POST | `/operator/campaigns/{campaign}/ledger/{entry}/reverse` | `campaigns.ledger.create` | Append a linked reversal with a required reason |
| PUT | `/operator/campaigns/{campaign}` | `campaigns.update` | Update campaign content and target amount |
| PATCH | `/operator/campaigns/{campaign}/status` | `campaigns.update` | Activate/deactivate; completed campaigns use reactivate |
| PATCH | `/operator/campaigns/{campaign}/featured` | `campaigns.feature` | Set the single active featured campaign |
| DELETE | `/operator/campaigns/{campaign}` | `campaigns.delete` | Soft-delete campaign |
| POST | `/operator/campaigns/{id}/restore` | `campaigns.restore` | Restore a soft-deleted campaign |
| POST | `/operator/campaigns/{campaign}/reactivate` | `campaigns.reactivate` | Reactivate an expired campaign after its expiry is corrected |

### `GET /health`

Example response:

```json
{
  "ok": true,
  "service": "titip-kebaikan-api",
  "version": "v1"
}
```

### `GET /auth/user`

Requires an authenticated Sanctum session. Example shape:

```json
{
  "data": {
    "id": 1,
    "name": "Sample User",
    "email": "user.test@example.com",
    "roles": ["admin"],
    "permissions": [],
    "status": "active",
    "is_active": true
  }
}
```

Unauthenticated requests receive `401`. Inactive accounts cannot sign in
(same 422 as invalid credentials) and authenticated inactive sessions receive
`403` with message `Akun ini tidak aktif.`

### Operator Campaigns

All operator Campaign endpoints use Sanctum and the listed per-user permission.
The `campaigns.view` permission also gates category choices. Campaign list
filters are server-side:

- `status`: `active` (default), `inactive`, `completed`, `trashed`, or `all`;
- optional `search`, `category_id`, `page`, and `per_page` (maximum 100).

Campaign slugs are generated on creation and stay stable when a campaign name
changes. Only one active campaign can be featured at a time. Expiry is a
Jakarta-local calendar date; campaigns remain active through that date and are
completed by the scheduled `campaigns:complete-expired` command after it ends.
Reactivation requires the expiry date to be cleared or moved into the future.
Target-reached completion is deferred until the Donation context is available.

Financial values are returned as decimal strings. `target_amount` is editable;
manual `collected_amount`, `disbursed_amount`, `operational_amount`, and
`volunteer_amount` inputs are rejected. Ledger totals are derived from ledger
entries. `collected_amount` is currently `null` because successful donations
are not implemented yet; no collected amount is fabricated. Campaign image
upload is deferred with the Media storage decision.

Ledger entries support `disbursed`, `operational`, and `volunteer` types.
Entries require a positive amount and description; they cannot be edited or
deleted. A correction creates one exact, negative reversal linked to the
original entry (`reversal_of_id`) with a required reason. Reversals cannot
themselves be reversed; record a corrected positive entry after reversing.
Listing is paginated with optional `page` and `per_page` (maximum 100).
`campaigns.ledger.view` and `campaigns.ledger.create` are separate permissions.

Public `GET /campaigns` and `GET /campaigns/{slug}` are not implemented in this
operator-first slice. The `/operator` prefix keeps these future public paths
available without mixing public reads with operator filters or trashed records.

## Planned surfaces (not implemented yet)

Auth (`/auth/...`) and Users (`/users/...`) are **implemented** — see catalog above.
Remaining prefixes are targets from the boundary map; freeze only after clients ship:

| Area | Target prefix | Status |
| ---- | ------------- | ------ |
| Campaign public reads | `/campaigns/...` | Planned; operator API is implemented at `/operator/campaigns/...` |
| Donations | `/donations/...` | Not implemented |
| Donors | `/donors/...` | Not implemented |
| Payments | `/payments/...` + webhooks | Not implemented |
| Content | `/content/...` | Not implemented |
| Media | `/media/...` | Not implemented |
| Dashboard | `/dashboard/...` (summary API; Nuxt shell already exists) | Not implemented |
| Audit | `/audit-logs/...` | Not implemented |

Payment integration uses Midtrans **Core API** (not Snap). Webhook routes must
verify signatures and stay idempotent; Laravel decides donation status.

## Errors

- Validation failures: `422` with Laravel validation envelope
- Unauthenticated: `401`
- Unauthorized: `403`
- Not found: `404`

Prefer stable JSON shapes; change contracts only intentionally and update
Nuxt consumers + tests together.

## Related

- Live routes: `php artisan route:list --path=api/v1` from `backend/`
- Frontend client: `frontend/app/services/api.ts`
