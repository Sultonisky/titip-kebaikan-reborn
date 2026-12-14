# Keep It Out of Git — post-install setup (for coding agents)

**Status: completed for initial Titip Kebaikan Reborn wiring (2026-12-14).**

Installer version: **0.1.6**  
Also see machine-readable: `.agents/keep-it-out-of-git.INSTALL.json`

## Completed for this repo

1. Private storage set to `backend/storage/app/private/` in root `AGENTS.md` and Copilot instructions
2. `scripts/check-sensitive-paths.sh` adapted for monorepo paths + private storage
3. `gitleaks.toml` + root `.github/workflows/ci.yml` (job `sensitive-data`) present
4. Skills installed under `.agents/skills/` and `.cursor/skills/`
5. `.cursor/rules/sensitive-data-git.mdc` always-on rule added
6. `DatabaseSeeder` uses fictional Sample identity and refuses production
7. Root/backend/frontend `AGENTS.md` + `docs/boundary-map.md` document architecture

## Remaining human steps

1. `git init` at monorepo root (if not already) so `git ls-files` path checks run
2. `git add` + commit/PR the agent/guard files you want to keep
3. Re-run pack updates with:
   `npx --yes github:Sultonisky/keep-it-out-of-git@main update`

## Skills to read

- `.agents/skills/sensitive-data-git/SKILL.md`
- `.agents/skills/safe-demo-data/SKILL.md`
- `.agents/skills/sensitive-path-guard/SKILL.md`
- `.agents/skills/gitleaks-guard/SKILL.md`

Pack upstream: https://github.com/Sultonisky/keep-it-out-of-git
