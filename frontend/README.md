# Titip Kebaikan Reborn — Frontend

Nuxt 4 (Vue 3 + TypeScript) client for Titip Kebaikan Reborn. Laravel owns
business rules; this app owns UI, client state, and API consumption.

## Quick start

```powershell
npm install
Copy-Item .env.example .env
npm run dev
```

App: `http://localhost:3000`  
API base: `NUXT_PUBLIC_API_BASE_URL` → `http://localhost:8000/api/v1`

## Important paths

| Path | Role |
| ---- | ---- |
| `app/pages/` | File-based routes |
| `app/components/` | Reusable UI |
| `app/services/` | HTTP / API access |
| `app/stores/` | Pinia state |
| `app/types/` | Shared types |
| `test/unit/` | Vitest unit tests |
| `test/nuxt/` | Nuxt-environment tests (as added) |

## Commands

```powershell
npm run typecheck
npm run lint
npm run test
npm run build
```

## Auth note

Sanctum cookie auth: request CSRF from the API origin, then call authenticated
endpoints with credentials. Do not store session tokens in `localStorage`.

## Docs

- Monorepo overview: [`../README.md`](../README.md)
- Development: [`../DEVELOPMENT.md`](../DEVELOPMENT.md)
- API catalog: [`../API.md`](../API.md)
- Agent rules: [`AGENTS.md`](./AGENTS.md) and [`../AGENTS.md`](../AGENTS.md)
