# Security Policy

## Project status and scope

Titip Kebaikan Reborn is proprietary application software. It is not an
open-source product. Access to the repository, application, configuration,
deployment details, and donor/donation data should be limited to authorized
personnel.

The supported application consists of the Laravel API in `backend/` and the
Nuxt client in `frontend/`.

## Reporting a vulnerability

Do not report suspected vulnerabilities in public issues, pull requests, or
other publicly accessible channels. Report them privately through the project
owner or designated security channel.

Include a concise description, the affected component or route, reproduction
steps or a minimal proof of concept, and the potential impact. Remove
credentials and personal data from any logs, screenshots, or sample requests.

Never include passwords, PINs, session values, access tokens, `.env` contents,
private keys, Midtrans server keys, or real donor/donation data in a report.

## Handling and disclosure

Reports are reviewed and handled internally by the project owner or designated
maintainers. Do not disclose a suspected vulnerability, exploit details, or
proprietary project information to third parties without written authorization.
This project does not provide a public vulnerability disclosure program.

## Security responsibilities

Contributors and maintainers must:

- Keep credentials, secrets, and real people data out of Git and application
  logs.
- Preserve server-side authentication, authorization, validation, throttling,
  and permission checks.
- Never treat hidden frontend controls as authorization.
- Keep operational imports and dumps in protected local storage
  (`backend/storage/app/private/`); do not commit them.
- Use fictional identities and credentials in tests, factories, seeders, and
  fixtures.
- Avoid exposing passwords, tokens, or other sensitive values in audit records
  or API responses.
- Treat Midtrans webhooks as untrusted until signature verification succeeds;
  keep settlement decisions in Laravel Actions.

## Last updated

2026-12-14
