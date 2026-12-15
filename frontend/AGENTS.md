# Frontend Agent Instructions

These instructions apply to the Nuxt application in this directory. Read them
together with the repository-level `../AGENTS.md`, `../docs/boundary-map.md`,
and `../docs/dashboard-ui.md` (operator shell + list-screen patterns) before
changing dashboard UI.

## Project baseline

- Nuxt 4 (`nuxt` app directory)
- Vue 3 + TypeScript
- Nuxt UI 4 + Tailwind CSS 4
- ESLint via `@nuxt/eslint`
- Node: use the version implied by the lockfile / CI (CI pin `24.22.1`)

Use scripts from `package.json`:

```powershell
npm run dev
npm run typecheck
npm run lint
npm run test
npm run build
```

Unit tests live under `test/unit/`; Nuxt-environment tests under `test/nuxt/`.
Optional future packages: see `../docs/optional-dependencies.md`.

Do not run `npm install`, `npm update`, or add dependencies unless the user
explicitly asks. Dependency changes must include `package.json` and the
lockfile together.

## Role in the architecture

Nuxt is the **UI client** for the Laravel API.

Nuxt owns:

- pages, layouts, components, and presentation state;
- typed API access and client-side stores;
- loading / empty / validation / error UX;
- SSR/prerender behavior configured in `nuxt.config.ts`.

Nuxt does **not** own:

- final authorization decisions;
- donation/payment eligibility or settlement rules;
- donor PII authority;
- inventing response shapes that the API does not return.

Never treat a hidden button as security. Never store passwords, PINs, session
tokens, or gateway secrets in `localStorage`, `sessionStorage`, or URLs.

## Source structure

Prefer growing toward this layout under `app/`:

```text
app/
├── assets/           # Global CSS and static assets
├── components/       # Reusable UI (dashboard/* for operator shell helpers)
├── composables/      # Reusable Vue composition logic
├── layouts/          # Layout shells (`dashboard.vue` for operators)
├── middleware/       # Nuxt route middleware (UX gates only)
├── pages/            # File-based routes
│   ├── login.vue     # Guest SPA login
│   └── dashboard/    # Operator screens (parent `dashboard.vue` owns auth + layout)
├── services/         # HTTP clients and API access (preferred)
├── stores/           # Pinia shared state
├── types/            # Shared API/domain TypeScript types
├── utils/            # Small framework-independent helpers
├── app.config.ts
└── app.vue
```

Group new files by responsibility. Keep API calls out of presentational
components when a service or store should own them.

## Layer responsibilities

### Services

Put backend HTTP access in `app/services` once the API exists:

- reuse one shared `$fetch`/ofetch client configured for credentials/CSRF;
- define request and response types at the API boundary;
- preserve the `/api/v1` contract and backend envelopes;
- keep endpoint paths and payload mapping out of pages;
- let HTTP errors propagate unless the service has a deliberate typed
  translation.

### Stores

Use Pinia (`app/stores`) for state shared across routes. Stores own server
data, loading flags, auth/session mirrors for UX, and mutations that call
services. Keep purely local UI state (modal open, tab, draft field) in the
component unless it must be shared.

### Pages and components

Pages coordinate route-level behavior. Components should be small, typed, and
reusable. Prefer Nuxt UI primitives already in the project before inventing
parallel design systems.

### Operator dashboard UI (locked pattern)

Follow `../docs/dashboard-ui.md`. Do not invent a second dashboard chrome.

- Shell composer: `layouts/dashboard.vue` wires
  `DashboardSidebar` / `DashboardTopbar` / `DashboardFooter` (collapsible
  desktop sidebar, mobile slideover, topbar with title / date / notifications /
  color mode / user / logout, full-width scrolling main).
- Nav items and page titles live in `utils/dashboard.ts` — extend there when
  adding routes.
- Parent route `pages/dashboard.vue` owns `middleware: ['auth']` and
  `layout: 'dashboard'`. Child pages under `pages/dashboard/` inherit that.
- List/management screens (template: `pages/dashboard/users.vue`):
  toolbar (copy + count, search, filter reset, Tambah) → `UTabs` filters →
  `UCard` + `UTable` (skeleton / empty) → pagination → confirm/edit modals.
- Reuse `DashboardEmpty`, `DashboardTableSkeleton`,
  `DashboardFilterResetButton`, and `DashboardDateRangeFilter` (for
  `date_from`/`date_to` filters — do not invent raw dual `type="date"` inputs).
- Server-side search/filters/pagination via `services/*`. Soft-delete and
  `is_active` (or equivalent status) stay separate when both exist.
- Permission checks in UI are UX only; Laravel remains authority.
- Dashboard/login stay SPA-oriented for Sanctum cookies (`ssr: false`,
  client-side auth/guest middleware). Do not restore sessions via SSR
  `useRequestFetch` to the API origin.

### Middleware

Nuxt middleware may redirect unauthenticated users for UX. It must not
reimplement backend authorization rules or invent ad hoc security checks that
the API does not enforce. Auth/guest session restore for Sanctum must run in
the browser (see `docs/dashboard-ui.md`).

### Types

Keep shared API types in `app/types` (or colocated next to a private service).
When Laravel responses change, update types, services, stores, and pages
together. Avoid `any` and unchecked casts when a proper type is possible.

## Public vs operator surfaces

- Public marketing / donate flows must not assume dashboard session cookies
  beyond what the API allows for guests.
- Operator dashboard screens call authenticated `/api/v1` endpoints only.
- Do not mix operator-only components into public pages without an explicit
  product decision.

## Timezone and copy

- Format dates/times for `Asia/Jakarta` consistently with the API.
- Default user-facing strings to Indonesian unless the existing UI or a
  third-party constraint requires otherwise.

## Sensitive data

Follow root `../AGENTS.md` → Keep It Out of Git.

- Do not commit real donor lists, donation CSVs, or screenshots with PII.
- Do not hard-code live API keys or `.env` values into the frontend.
- Prefer fictional sample copy in Storybook/demo fixtures if added later.

## Validation

For frontend changes:

```powershell
npm run typecheck
npm run lint
npm run test
npm run test:e2e
npm run build
```

Run the subset that matches the change (typecheck for TS/Vue contracts, lint
for logic/template, build for Nuxt/Vite production readiness).

## Code style

- Prefer explicit types at API boundaries.
- Follow existing Nuxt auto-import conventions; do not fight the framework.
- Keep changes focused; avoid drive-by refactors and dependency sprawl.
- Do not claim tests or builds passed unless they were actually run.
