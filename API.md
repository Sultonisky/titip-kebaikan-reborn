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
| GET | `/users/{user}` | `users.view` | User detail |
| PUT | `/users/{user}` | `users.update` | Update user identity/role |
| PATCH | `/users/{user}/status` | `users.update` | Activate/deactivate account (`is_active`) |
| DELETE | `/users/{user}` | `users.delete` | Soft-delete user |
| POST | `/users/{id}/restore` | `users.restore` | Restore trashed user |
| GET | `/users/{user}/permissions` | `users.permissions.view` | Permission catalog/direct permissions |
| PUT | `/users/{user}/permissions` | `users.permissions.update` | Replace direct user permissions |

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

## Planned surfaces (not implemented yet)

Auth (`/auth/...`) and Users (`/users/...`) are **implemented** — see catalog above.
Remaining prefixes are targets from the boundary map; freeze only after clients ship:

| Area      | Target prefix              |
| --------- | -------------------------- |
| Campaigns | `/campaigns/...`           |
| Donations | `/donations/...`           |
| Donors    | `/donors/...`              |
| Payments  | `/payments/...` + webhooks |
| Content   | `/content/...`             |
| Media     | `/media/...`               |
| Dashboard | `/dashboard/...` (summary API; Nuxt shell already exists) |
| Audit     | `/audit-logs/...`          |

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
