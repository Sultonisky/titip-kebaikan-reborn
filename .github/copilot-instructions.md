# GitHub Copilot instructions

Read root `AGENTS.md`, `backend/AGENTS.md`, `frontend/AGENTS.md`, and
`docs/boundary-map.md` before large changes. This monorepo is Laravel 13 API +
Nuxt 4; Laravel owns business rules under `/api/v1`.

<!-- keep-it-out-of-git:start -->
## Keep It Out of Git

People data and secrets do not belong in git. Demo seeders/fixtures may stay in
git only when fictional and environment-guarded.

### Private storage (not git)

- **This repo uses:** `backend/storage/app/private/`
- Never force-add gitignored private storage
- Real dumps/imports stay local; use anonymized `Sample…` / `Test…` / Faker in tests

### Guards

- Path check: `bash scripts/check-sensitive-paths.sh` (Git Bash/WSL on Windows)
- Secret scan: gitleaks (see `gitleaks.toml` / CI) when present
- CI: `.github/workflows/ci.yml` (job `sensitive-data`)
- Never commit SSH/VPS/deploy keys (`id_ed25519`, `.pub`, `.ssh/`) — use Actions secrets
- **Agents must skip** user-private keys: do not search, open, or print
  `id_ed25519` / `.pub` / `.ssh/` / live `.env` / cloud cred JSON. Point to
  Actions secret **names** only — never ask the user to paste private key material
- Skills: `.agents/skills/` (optional `.cursor/skills/`)

### Safe demo data

- Seeders/factories/fixtures: fictional only
- Demo seeders must refuse production
- Bootstrap passwords from env/config — never hardcode live secrets

Skill details: `.agents/skills/*/SKILL.md` and `templates.md`.
<!-- keep-it-out-of-git:end -->
