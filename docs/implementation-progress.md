# Implementation progress — Titip Kebaikan Reborn

Dokumen ini mencatat status implementasi Reborn secara bertahap.
Gunakan sebagai checklist kerja: tambahkan item saat selesai, pindahkan item
antar fase sesuai urutan implementasi, dan jangan menandai selesai hanya
karena source code atau migration sudah dibuat.

## Product decisions final

- Domain utama memakai nama **Campaign**, bukan `Program`.
- Reborn memakai role **Super Admin, Admin, dan User**.
- Permissions ditugaskan **per user**, bukan diwariskan sebagai hak bawaan role.
- Implementasi dilakukan satu bounded context pada satu waktu.
- Urutan: Foundation → Identity → Campaign → Donor/Donation/Payment →
  public donate UX → operator UX → Dashboard → secondary domains.
- Midtrans tetap memakai **Core API**, mengikuti pola legacy.
- Donation mendukung one-time dan monthly.
- Tidak ada pencatatan atau pembuatan donation manual dari dashboard.
- `collected_amount` campaign hanya berasal dari successful donations.
- Operational, disbursed, dan volunteer amounts dapat diinput manual oleh user
  berpermission dan dicatat sebagai ledger terpisah.
- Financial totals dihitung dinamis dari donation/ledger yang sah.
- Force-delete tidak tersedia; data sensitif dan riwayat dipertahankan.
- Kotak Amal adalah subtype Campaign; dashboard operator didahulukan dan public flow tetap ditunda.
- LPYA masuk fase lanjut dengan permissions dan private PII storage.
- Qurban out untuk saat ini.

## Status keseluruhan

| Phase | Status | Catatan |
| --- | --- | --- |
| 0 — Foundation | Selesai sebagai scaffold | Masih perlu konteks domain yang nyata |
| 1 — Identity | Selesai sebagai implementasi awal | Login/logout/session Sanctum (SPA cookie), CSRF, role, `is_active`, permission per user, user CRUD + soft-delete tanpa force-delete |
| 2 — Campaign | Sedang berjalan | Operator API dan halaman dashboard selesai; public campaign reads/pages ditunda; integrasi Donation menyusul |
| 3 — Donor/Donation/Payment | Sedang berjalan | Donor + Donation model/API/UI operator + export Excel + date filter (Donasi); Payment/Midtrans menyusul |
| 4 — Public donate UX | Belum dimulai | |
| 5 — Operator campaign/donation UX | Sedang berjalan | Campaign, ledger, donation, donor, export, date range, column sort selesai |
| 6 — Dashboard | Sedang berjalan | Ringkasan API dan metrik live tersedia; notifikasi/riwayat aktivitas masih placeholder |
| 7 — Content/Media | Implementasi awal | Operator + public Gallery API/pages dan multi-image CRUD tersedia; operator Sponsorship API/dashboard aktif/nonaktif tersedia; public sponsorship dan export menyusul; storage masih sementara |
| 8 — Kotak Amal/LPYA | Sedang berjalan | Operator Kotak Amal tersedia sebagai subtype Campaign; media via `MEDIA_DISK` masih sementara; public flow dan LPYA menyusul |

## Pembaruan terbaru (Identity + auth UX)

- [x] Sanctum SPA session: route API **tanpa** middleware `web` ganda (hanya `statefulApi` + `auth:sanctum`) agar cookie sesi tetap valid setelah refresh browser.
- [x] Nuxt auth/guest middleware restore sesi di browser saja; `/dashboard/**` dan `/login` `ssr: false` (cookie API cross-origin).
- [x] API client menyelaraskan host `localhost` / `127.0.0.1` agar cookie Sanctum tidak hilang.
- [x] Kolom `users.is_active`; login mensyaratkan credential cocok **dan** akun aktif.
- [x] Middleware `user.active` menolak request terautentikasi jika akun dinonaktifkan di tengah sesi (`403`).
- [x] `PATCH /api/v1/users/{user}/status` untuk aktifkan/nonaktifkan (tidak boleh ubah status diri sendiri).
- [x] Nuxt users: tab **Aktif / Nonaktif / Terhapus**, kolom status, aksi aktifkan/nonaktifkan terpisah dari soft-delete.
- [x] Feature tests auth (termasuk inactive login) dan user status/filter; `API.md` + progress docs diselaraskan.
- [x] Konvensi UI dashboard didokumentasikan di `docs/dashboard-ui.md` (shell + pola list users) dan di-wire ke `AGENTS.md` / `frontend/AGENTS.md`.

## Pembaruan terbaru (Donor + Donation operator slice)

- [x] Migration `donors`, `donations`, `payment_details` — donor dan donation bersifat immutable record (tidak ada soft-delete).
- [x] Enum `DonationStatus` (`pending/completed/failed/expired`) dan `DonationType` (`one_time/monthly`).
- [x] Model `Donor`, `Donation`, `PaymentDetail` dengan casts, relasi, dan helper `generateOrderId`/`generateNoRef`.
- [x] Factory `DonorFactory`, `DonationFactory`, `PaymentDetailFactory` — semua fictional/anonymized.
- [x] Policy `DonorPolicy`, `DonationPolicy` — permission `donors.view`, `donations.view`.
- [x] `DonationQueryService` — paginate dengan filter status/type/campaign/donor/search, eager-load relations.
- [x] Operator API: `GET /operator/donations`, `/operator/donations/{id}`, `/operator/donors`, `/operator/donors/{id}`.
- [x] Permission `donations.view` dan `donors.view` ditambah ke `RolePermissionSeeder`.
- [x] 21 feature tests donation — semua pass.
- [x] Nuxt `/dashboard/donations` — list dengan filter tabs status (5 nilai) + filter tabs jenis (Sekali/Bulanan), kolom jenis sebagai badge, search, pagination.
- [x] Nuxt `/dashboard/donations/[id]` — detail donasi, info donatur, info pembayaran.
- [x] Nuxt `/dashboard/donors` — list search-only (master directory), stats columns, pagination.
- [x] Nuxt `/dashboard/donors/[id]` — profil + ringkasan stats + riwayat donasi tertaut.
- [x] Export Excel mass + single untuk Donasi/Donatur (`donations.export`, `donors.export`); PhpSpreadsheet via Maatwebsite Excel.
- [x] Date range `date_from`/`date_to` di API list+export Donasi/Donatur; UI filter tanggal hanya di Donasi (`DashboardDateRangeFilter`).
- [x] Server-side column sort (`sort_by`/`sort_direction`); default `number` asc (No. 1…n).

- [x] Category master migration/model dan kategori awal Santunan, Pendidikan, Pembangunan, Bantuan, dan Lainnya.
- [x] `CategorySeeder` dipisah dari `DatabaseSeeder` — aman dijalankan di environment mana pun termasuk production; demo seeder tidak lagi menyertakannya.
- [x] Campaign migration/model, financial target terpisah, dan append-only ledger untuk disalurkan/operasional/relawan.
- [x] Operator Campaign API dengan permission per-user, validasi, Resource, query service, status Aktif/Nonaktif, featured, dan reaktivasi setelah expiry dikoreksi.
- [x] Slug dibuat otomatis dan stabil saat nama berubah; maksimal satu Campaign aktif featured.
- [x] Dana terkumpul tidak dapat diedit; nilainya `null` sampai context Donation menyediakan sumber successful donations.
- [x] Expiry campaign diproses oleh scheduler Laravel; completion karena target menunggu integrasi Donation.
- [x] Nuxt `/dashboard/campaigns` memakai search/filter/pagination server-side dan pola dashboard Users.
- [x] Dashboard detail kampanye menampilkan informasi dan ringkasan finansial; daftar menyediakan tautan detail.
- [x] API/UI ledger operator: daftar dan pencatatan ledger dengan permission terpisah; koreksi dibuat sebagai reversal tertaut, bukan edit/hapus.
- [x] Upload gambar Campaign ditunda sampai keputusan Media/storage.
- [ ] Public `GET /campaigns`, `GET /campaigns/{slug}`, dan halaman publik campaign.

## Sudah dikerjakan

### Architecture and repository

- [x] Monorepo Reborn: Laravel API + Nuxt 4.
- [x] ADR modular monolith.
- [x] Boundary map untuk bounded contexts.
- [x] Nested AGENTS instructions untuk root, backend, dan frontend.
- [x] API-first convention under `/api/v1`.
- [x] Asia/Jakarta timezone policy.
- [x] Keep-it-out-of-git guard dan sensitive-path script.
- [x] CI foundation for sensitive-data/backend/frontend.
- [x] Legacy inventory, E2E audit, dan port map documentation.
- [x] Role model final direpresentasikan sebagai enum:
  `SUPER_ADMIN`, `ADMIN`, `USER`.
- [x] Final product decisions tercatat di docs.

### Backend foundation

- [x] Laravel 13 / PHP 8.4 project scaffold.
- [x] Sanctum installed/configured.
- [x] Spatie Permission installed and permission tables migrated.
- [x] Spatie Activitylog installed and activity table available; operator Audit Logs UI/API reads it (mutations + auth only).
- [x] Laravel Maatwebsite Excel dependencies available.
- [x] Midtrans PHP SDK dependency available.
- [x] `MidtransConfigurator` service for Core API configuration.
- [x] Health endpoint: `GET /api/v1/health`.
- [x] Authenticated session endpoint: `GET /api/v1/auth/user`.
- [x] Initial `UserSessionResource`.
- [x] SQLite local test setup; PostgreSQL preferred for shared/staging.
- [x] Default database/job/cache migrations.

### Frontend foundation

- [x] Nuxt 4 / Vue 3 / TypeScript scaffold.
- [x] Pinia store foundation.
- [x] Shared API client with credentials, CSRF helper, and localhost/127.0.0.1 host alignment.
- [x] Auth session store (`initialized` + session restore) and auth session type (`is_active` / `status`).
- [x] Health/API client helpers.
- [x] Initial index and reusable component scaffolding.
- [x] Validation utility foundation.
- [x] Vitest/Nuxt test setup.

### Test and quality foundation

- [x] Laravel PHPUnit test setup.
- [x] Narrow backend test suite has been run successfully at scaffold stage.
- [x] Laravel Pint formatting has been applied to changed PHP files.
- [x] Sensitive-path guard has passed.
- [x] Frontend package scripts for typecheck, lint, test, and build are present.
- [x] Playwright browser E2E covers Super Admin access, campaign creation, and stale search responses.

## Belum dikerjakan

### Phase 1 — Identity

- [x] Permission catalog for Reborn capabilities.
- [x] Assign permissions directly to a user.
- [x] User list/create/show/update/status API; akun dinonaktifkan sebagai pengganti soft-delete/restore.
- [x] Permission update API.
- [x] Permission-target API and direct-assignment protection; Super Admin accounts are excluded because they bypass the catalog.
- [x] Login API (credential cocok **dan** `is_active = true`; inactive → 422 sama seperti credential salah).
- [x] Logout API.
- [x] Authenticated `/auth/user` session API (termasuk `status` / `is_active`).
- [x] User `is_active` column + `PATCH /users/{user}/status`.
- [x] Middleware `user.active` menolak sesi akun nonaktif (`403`).
- [x] Sanctum first-party cookie stack tanpa double `web` middleware pada route API.
- [ ] Forgot-password/reset flow if included in product scope.
- [ ] Email verification policy if included.
- [ ] Session timeout/lockout policy if included.
- [x] Nuxt login form and auth store.
- [x] Nuxt API client fetches the Sanctum CSRF cookie and sends `X-XSRF-TOKEN` on state-changing requests.
- [x] Login distinguishes invalid credentials and expired CSRF sessions in its error feedback.
- [x] Nuxt UX middleware for login/guest (client-side session restore; dashboard/login SPA-only).
- [x] Login/logout redirect wiring to the authenticated `/dashboard` entry route.
- [x] Feature tests for Super Admin/Admin/User, permission combinations, inactive login, and status toggle.

### Phase 2 — Campaign

- [x] Category migration/model.
- [x] Campaign migration/model.
- [x] Campaign target financial record and separate append-only ledger model.
- [x] Campaign slug, featured, expiry completion, and expired-campaign reactivation rules.
- [x] Campaign Action/FormRequest/Resource/Service.
- [x] Campaign policy/permission checks.
- [ ] Public `GET /campaigns`.
- [ ] Public `GET /campaigns/{slug}`.
- [x] Operator create/update/status/reactivate endpoints (under `/operator/campaigns`); hapus/pulihkan kampanye diganti status Aktif/Nonaktif.
- [x] No manual campaign collected amount edit; the API rejects these inputs.
- [ ] Public Campaign Nuxt pages.
- [x] Operator Campaign Nuxt management page.
- [x] Browser E2E for Super Admin access, operator campaign creation, out-of-order search responses, and ledger create/reversal from campaign detail.
- [x] Campaign API tests for validation, authorization, lifecycle status, and ledger-derived totals.
- [x] Ledger entry management UI/API for operator dashboard; immutable corrections use linked reversal entries.

### Phase 3 — Donor and Donation

- [x] Donor model/resource with restricted access; immutable record (no delete).
- [x] Donation migration/model/status machine (`pending/completed/failed/expired`).
- [x] Monthly and one-time donation support.
- [ ] Donation create for public flow only.
- [x] Explicitly forbid dashboard/administrator manual donation creation.
- [ ] Donation transaction boundaries and idempotency.
- [x] Operator list/detail/filter with permissions (`donations.view`, `donors.view`).
- [x] Export mass/single Excel + permissions (`donations.export`, `donors.export`); seeder `ExportPermissionsSeeder`.
- [x] Date range filter API (`date_from`/`date_to`) on donation/donor list and mass export.
- [x] No soft-delete or force-delete on donor/donation records.

### Phase 4 — Payment

- [ ] Midtrans Core API charge action.
- [ ] BSI/VA and QRIS support.
- [ ] Payment intent model.
- [ ] Payment method/VA/QR/expiry normalized data.
- [ ] Signature-verified webhook.
- [ ] Idempotent webhook event handling.
- [ ] Gross amount/order_id/status validation.
- [ ] Status poll endpoint.
- [ ] Protected QRIS download.
- [ ] Separate gateway facts and Donation outcome.
- [ ] Payment and webhook audit tests.

### Phase 5 — Public donation UX

- [ ] Campaign browse/detail pages.
- [ ] Donor input UI and validation UX.
- [ ] Agreement acceptance UI.
- [ ] Anonymous donation behavior.
- [ ] Payment instruction display.
- [ ] Status polling UX.
- [ ] QRIS download UX.
- [ ] Public API error/loading/expired states.

### Phase 6 — Operator UX and Dashboard

- [x] Nuxt UI dashboard layout with responsive navigation, full-width content, and color-mode control.
- [x] Account identity and logout moved to the dashboard topbar.
- [x] Notification popover with an explicit not-yet-connected empty state.
- [x] Centralized brand and semantic color tokens for primary, secondary, success, info, warning, error, and neutral UI states.
- [x] Dashboard overview with permission-filtered live summary metrics; activity history and notifications remain explicit placeholders.
- [x] User management screen for listing, creating, updating, soft-deleting, and restoring users through the existing API.
- [x] User account status UI: filter tabs Aktif / Nonaktif / Terhapus, status badge, and activate/deactivate actions (soft-delete tetap terpisah).
- [x] Nuxt UI search input and status tabs use server-side name/email search plus `is_active` / trashed filters across paginated user results.
- [x] Direct permission assignment UI with searchable user selection, grouped catalog, and save/reset actions; Super Admin targets are excluded.
- [x] Operator campaign management, including create/update/status/reactivate/featured actions.
- [x] Ledger entry UI for operational/disbursed/volunteer values; immutable corrections use linked reversal entries.
- [x] Donation list with status tabs (5 values), type tabs (Sekali/Bulanan), search, date range, export, sort, and pagination; detail view with donor and payment info.
- [x] Donor list with search, stats columns, export, sort, and pagination (no date-range UI); detail adds kampanye paling sering + full ringkasan.
- [x] Export UI: toolbar mass export (success) + per-row export; gated by `donations.export` / `donors.export`.
- [x] `GET /api/v1/dashboard/summary` dengan metrik Kampanye/Donasi/Donatur sesuai permission; Nuxt overview memuat kartu ringkasan dan tren donasi tahunan.
- [x] Donation/donor export permissions seeded; broader report/PII export policy still open.
- [x] Date range filter on Donasi via `DashboardDateRangeFilter` (Nuxt UI `UInputDate` + `UCalendar`; API `date_from`/`date_to`). Donatur list stays search-only.
- [x] Server-side table column sorting on Users/Kampanye/Donasi/Donatur (`sort_by`/`sort_direction`, default `number` asc, sortable No. column).
- [x] Audit Logs menu (`/dashboard/audit-logs`, permission `audit_logs.view`): Spatie Activitylog read API; log mutations + auth only (no ordinary GETs); password/PIN/token never in diff; filters log_name/event/date/search + detail modal.

### Phase 7 — Content and Media

- [x] Operator Gallery API, model multi-image, validation, permission catalog (`galleries.view/create/update/update_status`; penghapusan foto tambahan memakai `galleries.update`), status Aktif/Nonaktif, dan Nuxt CRUD screen.
- [x] Gallery media uses public local storage temporarily (`MEDIA_DISK=public`); metadata and relative file paths are stored in the database. Copy media to the target disk with unchanged relative paths and verify before changing the setting.
- [x] Gallery dashboard supports search, Active/Inactive/All filters, pagination, create/edit, cover replacement, appending/removing additional photos, and activate/deactivate status.
- [x] Public `GET /api/v1/galleries/categories`, list, and slug detail APIs; only active galleries, active public categories, and non-Kotak-Amal categories are included.
- [x] Public Nuxt `/galeri` list with category/search/pagination and `/galeri/{slug}` detail page.
- [x] Sponsorship sebagai domain terpisah: model/migration, API operator berizin, filter/search/sort/pagination, upload/penggantian foto, dan halaman dashboard dengan status Aktif/Nonaktif saja. Hanya sponsorship aktif yang akan masuk public listing; delete/restore tidak tersedia.
- [x] Permission Sponsorship dipisahkan: `sponsorships.update` untuk edit data, dan `sponsorships.update_status` khusus tombol toggle Aktif/Nonaktif.
- [ ] Export Sponsorship (single CSV + ekspor daftar) yang ada di legacy.
- [ ] Public sponsorship API/pages dari legacy.
- [ ] Public content API/pages.
- [ ] Long-term object storage choice and migration.
- [ ] Legal/about/homepage content.

### Phase 8 — Secondary and deferred domains

- [x] Kotak Amal as Campaign subtype with scoped operator API, dedicated permission catalog, CRUD, optional image via configurable `MEDIA_DISK`, status Aktif/Nonaktif, public active listing, and Nuxt dashboard.
- [ ] Public Kotak Amal pages/API.
- [x] LPYA murid and SAW operator context: models, permissions, manual input, C1-C5 scoring, normalization, ranking, recalculation, and Nuxt dashboard.
- [ ] LPYA Excel import preview/import with anonymized fixtures.
- [ ] Qurban remains out until explicitly reactivated.

## Verification checklist per context

Every implementation phase is complete only after all applicable items pass:

- [ ] Legacy behavior and Reborn rules have been reviewed.
- [ ] API route contract is frozen.
- [ ] Laravel FormRequest validates all input.
- [ ] Laravel Action owns write transaction.
- [ ] Resource owns public JSON shape.
- [ ] Server permission/policy is enforced.
- [ ] Nuxt service/type/store/page is synchronized.
- [ ] Feature tests cover success and important failure paths.
- [ ] Validation tests cover 422.
- [ ] Authentication tests cover 401.
- [ ] Authorization tests cover 403.
- [ ] Not-found tests cover 404.
- [ ] Idempotency/concurrency tests exist for payment and ledger changes.
- [ ] No real PII or secret enters fixtures/diff/logs.
- [ ] Sensitive-path guard passes.
- [ ] Relevant API and progress docs are updated.

## Export + date range (operator Donasi/Donatur)

Central notes (menggantikan root/docs/backend export notes serta
`frontend/EXPORT_INTEGRATION.md`).

### Export API

| Endpoint | Permission | Catatan |
| --- | --- | --- |
| `GET /api/v1/operator/donations/export` | `donations.export` | Mass; filter campaign/donor/status/type/search/date |
| `GET /api/v1/operator/donations/{id}/export` | `donations.export` (+ view) | Single |
| `GET /api/v1/operator/donors/export` | `donors.export` | Mass; filter search/date (API) |
| `GET /api/v1/operator/donors/{id}/export` | `donors.export` (+ view) | Single |

- Classes: `app/Exports/Donation/{Donations,Donation,Donors,Donor}Export.php`
  (`WithHeadings`, `WithMapping`, `ShouldAutoSize`, `WithStyles`)
- Mass = `FromQuery` + filters; single = `FromCollection` satu baris
- Controller: `DonationController::{exportDonations,exportDonation,exportDonors,exportDonor}`
- Policies: `DonationPolicy::export`, `DonorPolicy::export`
- Filename (WIB): `donasi_YYYYmmdd_HHiiss.xlsx`, `donasi_{order_id}_…xlsx`,
  `donatur_YYYYmmdd_HHiiss.xlsx`, `donatur_{id}_…xlsx`
- Auth: `auth:sanctum` + `user.active` → Policy → `Excel::download()` (tidak tulis disk/git)
- Tests: `ExportDonationTest`, `ExportDonorTest`, `DateRangeFilterTest`

**Kolom Excel donasi:** Order ID, No. Ref, Nama/Email/Telepon donatur, Kampanye,
Kategori, Jumlah (`Rp …`), Tipe, Status, Anonim, Pesan, Metode/Status bayar,
Tanggal dibuat/diperbarui.

**Kolom Excel donatur:** Nama, Email, Telepon, Jumlah donasi (count), Total
donasi (sum), Tanggal terdaftar, Terakhir diperbarui.

**PII:** anonim → nama `Anonim`, email/phone kosong; password/PIN/token tidak
pernah di-export; timestamp `Asia/Jakarta`.

### Frontend integration (actual)

- URL builders di `frontend/app/services/donations.ts`:
  `buildDonationsExportUrl`, `buildDonationExportUrl`,
  `buildDonorsExportUrl`, `buildDonorExportUrl` (pakai `apiBaseUrl` runtime config)
- Download: `window.location.href = url` (bukan `fetch`/`apiFetch`) agar browser
  ikut cookie Sanctum + dialog download dari `BinaryFileResponse`
- Query mass: ikut filter aktif list (status/type/search/date/sort bila relevan)
- UI Donasi/Donatur:
  - Mass: toolbar, icon `i-lucide-download`, label Export, `color="success"` /
    `variant="soft"`, `v-if` permission
  - Per-row: kolom Aksi, icon `i-lucide-file-down`, `variant="ghost"`, tooltip +
    `aria-label`
- Permission UX: `hasUiPermission(..., 'donations.export'|'donors.export')`
- Tidak perlu loading state khusus; error HTTP di-handle browser

**Manual smoke (frontend):**

- [ ] Mass/single export Donasi & Donatur (dengan & tanpa filter/search)
- [ ] Nama file Excel sesuai pola; isi selaras list; anonim tanpa PII
- [ ] Tanpa `*.export` → tombol hilang; hit URL langsung → 403

### Flow (ringkas)

```text
UI (permission UX) → GET export URL + cookies
  → Sanctum + user.active → Policy::export
  → Export class (PhpSpreadsheet) → BinaryFileResponse → download
```

Error HTTP (401/403/404/500) ditangani browser; frontend tidak perlu toast khusus
untuk response file download.

### Date range

- Params: `date_from`, `date_to` (`date_to >= date_from`), filter `created_at` via `whereDate`
- UI: `DashboardDateRangeFilter` compact di toolbar Donasi (setelah search); **tidak** di list Donatur
- Export mass menghormati date range bila dikirim

### Export permissions setup

Seeder: `database/seeders/ExportPermissionsSeeder.php` (`firstOrCreate`):

- `donations.export`, `donors.export`
- Auto-assign ke role Super Admin dan Admin (skip assign jika role belum ada)

```powershell
cd backend
php artisan db:seed --class=ExportPermissionsSeeder --force
php artisan route:list --path=export
# Jika permission tidak terasa: php artisan permission:cache-reset
```

Assign manual (role/user) via Spatie `givePermissionTo([...])` bila perlu.
Manual smoke: Admin → Donasi/Donatur → Export mass + per-row; tanpa permission →
tombol hilang + API 403.

## Verification commands

```powershell
# Root
bash scripts/check-sensitive-paths.sh

# Backend
cd backend
php artisan test
vendor/bin/pint --test
php artisan route:list --path=api/v1

# Frontend
cd frontend
npm run typecheck
npm run lint
npm run test
npm run build
```

## Related documents

Progress checklist **hanya** di file ini (`docs/implementation-progress.md`).

- [Docs index](./README.md)
- [Dashboard UI conventions](./dashboard-ui.md)
- [Architecture](../ARCHITECTURE.md)
- [API catalog](../API.md)
- [Boundary map](./boundary-map.md)
- [Legacy refine map](./legacy-refine.md)
- [Initial legacy audit](./legacy-port-audit.md)
- [Legacy E2E audit](./legacy-e2e-audit.md)
- [Repository instructions](../AGENTS.md)
