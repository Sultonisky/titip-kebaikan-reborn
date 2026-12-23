# API Reference

Titip Kebaikan Reborn API. One Laravel app under `/api/v1`.

Route modules live in `backend/routes/api/v1/`:

| Module | File         | Notes                                      |
| ------ | ------------ | ------------------------------------------ |
| Shared | `shared.php` | Health + auth session (more routes follow) |
| Campaigns | `campaigns.php` | Operator campaign and ledger APIs |
| Galleries | `galleries.php` | Public reads + operator CRUD; local media disk is temporary |
| Kotak Amal | `kotak-amal.php` | Dedicated operator CRUD for the Campaign subtype |
| Sponsorships | `sponsorships.php` | Dedicated operator CRUD for sponsorship programs |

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
| GET | `/users` | `users.view` | Paginated users; optional search and `is_active` filter |
| GET | `/dashboard/summary` | `auth:sanctum` | Permission-filtered live campaign, donation, and donor metrics |
| POST | `/users` | `users.create` | Create user and assign role/direct permissions |
| GET | `/users/permission-targets` | `users.permissions.view` | User choices for permission assignment; excludes Super Admin accounts |
| GET | `/users/{user}` | `users.view` | User detail |
| PUT | `/users/{user}` | `users.update` | Update user identity/role |
| PATCH | `/users/{user}/status` | `users.update_status` | Activate/deactivate account (`is_active`) |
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
| PATCH | `/operator/campaigns/{campaign}/status` | `campaigns.update_status` | Activate/deactivate campaign |
| PATCH | `/operator/campaigns/{campaign}/featured` | `campaigns.feature` | Set the single active featured campaign |
| POST | `/operator/campaigns/{campaign}/reactivate` | `campaigns.reactivate` | Reactivate expired or target-reached campaigns; expired campaigns require a valid future/no expiry date |
| GET | `/operator/kotak-amal` | `kotak_amal.view` | Paginated Kotak Amal partners; search, status, and sorting filters |
| POST | `/operator/kotak-amal` | `kotak_amal.create` | Create a Kotak Amal partner with optional image |
| GET | `/operator/kotak-amal/{id}` | `kotak_amal.view` | Kotak Amal partner detail |
| PUT | `/operator/kotak-amal/{id}` | `kotak_amal.update` | Update partner details and optionally replace its image |
| PATCH | `/operator/kotak-amal/{id}/status` | `kotak_amal.update_status` | Activate/deactivate partner; active partners are public |
| GET | `/kotak-amal` | Public | Paginated active Kotak Amal partners |
| GET | `/operator/sponsorships` | `sponsorships.view` | Paginated sponsorship programs; search, status, and sorting filters |
| POST | `/operator/sponsorships` | `sponsorships.create` | Create a sponsorship program with optional image |
| GET | `/operator/sponsorships/{id}` | `sponsorships.view` | Sponsorship program detail |
| PUT | `/operator/sponsorships/{id}` | `sponsorships.update` | Update program details and optionally replace its image |
| PATCH | `/operator/sponsorships/{id}/status` | `sponsorships.update_status` | Activate or deactivate a sponsorship program |
| GET | `/operator/lpya/students` | `lpya.students.view` | Paginated LPYA students; active/inactive and search filters |
| GET | `/operator/lpya/students/{student}` | `lpya.students.view` | LPYA student detail with report cards |
| PUT | `/operator/lpya/students/{student}` | `lpya.students.update` | Update LPYA student identity and school data |
| PATCH | `/operator/lpya/students/{student}/status` | `lpya.students.update_status` | Activate or deactivate LPYA student |
| GET | `/operator/lpya/saw` | `lpya.saw.view` | SAW C1-C5 result, normalization, preference, and ranking |
| POST | `/operator/lpya/saw/manual` | `lpya.saw.create` | Create multiple LPYA students and their first SAW report period |
| POST | `/operator/lpya/saw/recalculate` | `lpya.saw.update` | Recalculate persisted final scores for one or all periods |
| GET | `/operator/gallery-categories` | `galleries.view` | Active category choices for Gallery forms |
| GET | `/operator/galleries` | `galleries.view` | Paginated list; optional search, status, and sorting |
| POST | `/operator/galleries` | `galleries.create` | Create Gallery with required cover and optional photos |
| GET | `/operator/galleries/{gallery}` | `galleries.view` | Gallery detail and photo items |
| PUT | `/operator/galleries/{gallery}` | `galleries.update` | Update metadata, optionally replace cover or append photos |
| DELETE | `/operator/galleries/{gallery}/items/{item}` | `galleries.update` | Remove one additional photo and its file; item is scoped to its Gallery |
| PATCH | `/operator/galleries/{gallery}/status` | `galleries.update_status` | Activate/deactivate Gallery; active galleries are public |
| GET | `/galleries/categories` | Public | Active public Gallery categories; excludes Kotak Amal |
| GET | `/galleries` | Public | Paginated active public galleries; optional search/category/type filters |
| GET | `/galleries/{slug}` | Public | Active public Gallery detail and additional photo URLs |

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

### `GET /dashboard/summary`

Returns the current-year dashboard metrics. Each section is `null` unless the
authenticated user has its matching permission: `campaigns.view`,
`donations.view`, or `donors.view`. Super Admin bypasses these checks.

- `campaigns`: active and total non-deleted campaign counts.
- `donations`: completed amount, pending count and amount, plus twelve monthly
  completed-donation totals for the current year. Only completed donations
  contribute to collected totals.
- `donors`: registered donor count and distinct donors with completed
  donations. No donor identity fields are returned.

### Operator Campaigns

All operator Campaign endpoints use Sanctum and the listed per-user permission.
The `campaigns.view` permission also gates category choices. Campaign list
filters are server-side:

- `status`: `active` (default), `inactive`, `completed`, or `all`;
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
are not yet aggregated into campaign resources; no collected amount is
fabricated. General Campaign image upload remains deferred with the Media
storage decision; Kotak Amal image handling is documented below.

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

### Public Galleries

Public Gallery reads are available without authentication. The category
endpoint returns active categories except `kotak_amal`. The list endpoint
returns galleries whose category is active, never returns soft-deleted
galleries, and supports `search`, `category` (category slug), `type` (`photo`
or `video`), `page`, `per_page` (default 12, maximum 48), `sort_by` (`title`,
`date`, or `created_at`), and `sort_direction`. The default order is newest
`created_at` first. `GET /galleries/{slug}` returns the same public metadata plus ordered
additional photo URLs. Unknown, deleted, inactive-category, and Kotak Amal
galleries return `404`.

### Operator Galleries

Gallery list filters support `status` (`active` by default, `all`, or
`trashed`), optional `search`, `page`, `per_page` (maximum 100), `sort_by`
(`number`, `title`, `date`, or `created_at`), and `sort_direction`.

Gallery metadata and media paths are stored in the database; uploaded image
files currently use the configurable `MEDIA_DISK` (default `public`, local
`storage/app/public`). Run `php artisan storage:link` for local public URLs.
The disk is a temporary deployment choice: before changing it, copy files to
the new disk using the same relative paths, verify the assets, and only then
change `MEDIA_DISK`. The upload API accepts JPEG/JPG, PNG, GIF, or WebP images
up to 5 MB each, with up to 20 additional photos per request. A video gallery
requires a video URL. Updating may replace the cover and append photos.
`DELETE /operator/galleries/{gallery}/items/{item}` permanently removes one
additional photo and its file; the item must belong to the specified Gallery.
Soft-deleting a Gallery keeps its remaining media so it can be restored.

### Operator Kotak Amal

Kotak Amal partners are Campaign records in the `kotak_amal` category and are
managed through a dedicated operator API and dashboard menu. The regular
Campaign list, category selector, and record endpoints exclude this subtype.
The list accepts `status` (`active` by default, `inactive`, `completed`,
`trashed`, or `all`), optional `search`, `page`, `per_page` (maximum 100),
`sort_by` (`number`, `name`, or `created_at`), and `sort_direction` (`asc` or
`desc`). Create/update accept `name`, optional `address`, `description`,
`is_active`, and an optional JPEG/JPG, PNG, GIF, or WebP `image` up to 5 MB.
The campaign target amount is fixed at zero; finance fields are not editable
here. Images use the temporary `MEDIA_DISK` storage setting and responses
include `image_url`. The dashboard sends multipart updates using
`POST` + `_method=PUT`. Soft-deleted records can be restored; force-delete and
public Kotak Amal reads are not part of this dashboard-first slice.

### Operator Sponsorships

Sponsorship programs are a standalone content domain with `title`, `phone`,
`is_active`, and an optional image. The operator list supports `status`
(`active` by default, `inactive`, or `all`), optional search across title/phone,
pagination, and sorting by `number`, `title`, or `created_at`.
Images accept JPEG/JPG, PNG, GIF, or WebP up to 5 MB and use the configurable
`MEDIA_DISK` storage with relative paths stored in the database. Replacing an
image removes the previous file. Records cannot be deleted; change their status
with `PATCH /operator/sponsorships/{id}/status`. The future public listing must
include only records where `is_active` is `true`; public reads and CSV/PDF
exports are not included in this operator dashboard slice. The migration maps
previously soft-deleted sponsorship records to inactive before removing the
unused soft-delete column and permissions.

## Planned surfaces (not implemented yet)

Auth (`/auth/...`) and Users (`/users/...`) are **implemented** — see catalog above.
Remaining prefixes are targets from the boundary map; freeze only after clients ship:

| Area | Target prefix | Status |
| ---- | ------------- | ------ |
| Campaign public reads | `/campaigns/...` | Planned; operator API is implemented at `/operator/campaigns/...` |
| Donations | `/donations/...` | Not implemented |
| Donors | `/donors/...` | Not implemented |
| Payments | `/payments/...` + webhooks | Not implemented |
| Content | `/content/...` | Gallery reads use `/galleries/...`; other public content is not implemented |
| Media | `/media/...` | Gallery uploads use temporary configurable `MEDIA_DISK` |
| Dashboard | `/dashboard/summary` | Summary metrics implemented; activity and notifications remain unconnected |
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
