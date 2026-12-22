# Dashboard UI conventions — Titip Kebaikan Reborn

Canonical operator UI patterns for Nuxt. Follow these when adding dashboard
screens so agents do not reinvent layout or list UX. Reference
implementation: `frontend/app/layouts/dashboard.vue` (shell composer),
`frontend/app/components/dashboard/*`, `frontend/app/utils/dashboard.ts`
(nav + page titles), `frontend/app/pages/dashboard/users.vue` (list template).

Copy defaults to **Indonesian**. Dates/times use **Asia/Jakarta**.

## Shell layout (required)

Operator pages use `layout: 'dashboard'` from the parent route
`pages/dashboard.vue` (auth middleware lives there; child pages should not
re-declare auth/layout unless intentionally different).

```text
┌────────────┬──────────────────────────────────────────────┐
│ Sidebar    │ Topbar: menu toggle · page title · date      │
│ (collaps.) │         notifications · color mode · user ·  │
│            │         logout                               │
│            ├──────────────────────────────────────────────┤
│ Nav links  │ Main (scroll): page content                  │
│            │ Footer: AppCopyright                         │
└────────────┴──────────────────────────────────────────────┘
```

Rules:

- Full viewport height (`h-dvh`); sidebar + main; content scrolls in `main`.
- Content is **full width** inside the main pane (`px-4 sm:px-6 lg:px-8`), not
  a narrow centered card column.
- Desktop: collapsible sidebar (`DashboardSidebar`). Mobile: same nav in
  `USlideover`.
- Account identity and logout stay in the **topbar** (`DashboardTopbar`), not
  the sidebar.
- Page title and nav come from `utils/dashboard.ts` (`dashboardPageTitle`,
  `dashboardNavItems`). Extend that file when adding routes — do not hardcode
  titles only inside the layout.
- Prefer Nuxt UI + existing tokens (`bg-default`, `border-default`,
  `text-highlighted`, `text-muted`, brand primary). Do not invent a second
  dashboard chrome.

`layouts/dashboard.vue` only composes shell pieces; keep chrome in components:

| Piece | Location |
| ----- | -------- |
| Layout composer | `layouts/dashboard.vue` |
| Nav + titles config | `utils/dashboard.ts` |
| `DashboardSidebar` | Operator nav |
| `DashboardTopbar` | Menu toggles, title/date, user, logout |
| `DashboardNotificationsPopover` | Notification bell placeholder |
| `DashboardFooter` | Copyright footer |
| `DashboardEmpty` | Empty table / empty section state |
| `DashboardTableSkeleton` | Loading skeleton for list tables |
| `DashboardFilterResetButton` | Clear search + filters when dirty |
| `DashboardDateRangeFilter` | Rentang tanggal (`UInputDate` + `UCalendar` popover); `v-model:date-from` / `v-model:date-to` sebagai `YYYY-MM-DD` |

## List / management screen pattern (users is the template)

New CRUD/list operator screens (campaigns, donations, donors, …) should mirror
`/dashboard/users` unless a product decision says otherwise.

### Vertical structure

1. **Toolbar row** — short description + count on the left; search, filter
   reset, and primary “Tambah” (if permitted) on the right.
2. **Filter tabs** — one or more `UTabs` rows (`:content="false"`):
   - dimension tabs (e.g. role / category)
   - status tabs (e.g. Aktif / Nonaktif / Terhapus)
3. **Date range** — only on transactional / timeline lists (e.g. Donasi,
   Audit Logs), not master directories (e.g. Donatur). Put
   `DashboardDateRangeFilter` with `compact` in the toolbar **after the
   search bar**. Keep ISO strings for query/export.
4. **Table card** — `UCard` with zero body padding wrapping `UTable`.
5. **Pagination row** — “Menampilkan X–Y dari Z” + `UPagination` when the
   active filter uses server totals (do not paginate a client-only subset as if
   it were the full server page).
6. **Modals** — create/edit, confirm status change, confirm delete/restore;
   validation errors via `UAlert` inside the form modal.

### Data and permissions

- Load through `app/services/*` with the shared Sanctum API client.
- Gate actions with permission checks from the auth session
  (`users.view`, `users.create`, …). Hidden UI is UX only; API remains authority.
- Search: debounce (~300ms), server-side query params, reset to page 1 on
  change.
- Status / trashed filters: server-side query params; reset to page 1 on tab
  change.
- Soft-delete and account/record **status** are different concepts when both
  exist (users: Nonaktif = `is_active`, Terhapus = soft-delete).
- Loading: `DashboardTableSkeleton`. Empty: `DashboardEmpty` with contextual
  copy. Errors: `useToast` (and form `UAlert` for modal saves).
- Do not fabricate summary metrics; placeholders must say data is not connected
  yet.

### Table UX

- Add a leading **“No.”** column to dashboard data tables. Number rows by their
  displayed order and continue numbering across server-paginated pages; the
  first row is number 1, and its meaning follows the active sort order (not a
  permanent record ID).
- **Server-side column sort** (sibling Attendance pattern): `UTable` with
  `v-model:sorting`, `manual-sorting`, `createSortableHeader`, and
  `useDataTableSort` bridging to API `sort_by` / `sort_direction`. Default
  sort is **No.** (`sort_by=number`, `asc` → `id` asc, display 1…n). The No.
  column itself is sortable; `number` desc counts down from total via
  `tableRowNumber`. Other non-sortable columns set `enableSorting: false`.
- Columns: identity fields, status badge when relevant, timestamps
  (`Asia/Jakarta`), actions column centered.
- The actions column header must use the exact label **“Aksi”** on every
  dashboard table; do not use “Tindakan” or another variation.
- Row actions as compact ghost `UButton`s with `UTooltip` + `aria-label`
  (edit, activate/deactivate, archive/delete, restore).
- Block self-destructive actions (e.g. cannot deactivate/delete own user)
  with a disabled control + tooltip explanation.
- Confirm destructive or status-changing actions in `UModal` before calling
  the API.

### Auth / SSR note for dashboard routes

Sanctum cookies live on the API origin. Dashboard and login use client-side
session restore (`middleware/auth` and `guest` skip SSR; `routeRules` set
`ssr: false` for `/dashboard/**` and `/login`). Do not reintroduce SSR auth
checks that call the API via `useRequestFetch`.

## Overview / non-list pages

- Keep the same shell.
- Prefer one clear heading + short supporting text.
- Placeholder cards/sections must not invent numbers.
- Reuse empty/loading patterns from dashboard components when lists appear.

## When adding a new dashboard feature

1. Add API contract + tests on the backend first (or in the same change set).
2. Add `services` + `types`; wire the page under `pages/dashboard/…`.
3. Register sidebar nav + page title in `utils/dashboard.ts`.
4. Copy the users list layout for management screens.
5. Update `API.md` and `docs/implementation-progress.md`.
