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
2. Sign in via a future `POST /auth/login` (not shipped yet).
3. Keep the session cookie for subsequent requests.
4. Use `GET /auth/user` to restore the authenticated session.

Configure `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS` for the Nuxt
origin (default local `http://localhost:3000`).

Credentials are never returned in Resources. Do not store passwords, tokens,
or session values in browser storage.

## Endpoint catalog (current)

| Method | Path         | Guard          | Notes                                      |
| ------ | ------------ | -------------- | ------------------------------------------ |
| GET    | `/health`    | Public         | Liveness / version probe                   |
| GET    | `/auth/user` | `auth:sanctum` | Current operator session (`UserSession`) |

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
    "permissions": []
  }
}
```

Unauthenticated requests receive `401`.

## Planned surfaces (not implemented yet)

Prefixes are targets from the boundary map — freeze only after clients ship:

| Area      | Target prefix              |
| --------- | -------------------------- |
| Auth      | `/auth/...`                |
| Users     | `/users/...`               |
| Campaigns | `/campaigns/...`           |
| Donations | `/donations/...`           |
| Donors    | `/donors/...`              |
| Payments  | `/payments/...` + webhooks |
| Content   | `/content/...`             |
| Media     | `/media/...`               |
| Dashboard | `/dashboard/...`           |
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
