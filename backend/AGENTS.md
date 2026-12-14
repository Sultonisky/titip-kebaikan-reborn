# Backend Agent Instructions

These instructions apply to the Laravel API in this directory. Read them
together with the repository-level `../AGENTS.md` and `../docs/boundary-map.md`
before changing code.

## Project baseline

- PHP: 8.4 (CI pin `8.4.27`)
- PHP extensions (required — also declared in `composer.json`):
  `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `iconv`,
  `intl`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo`, `tokenizer`,
  `xml`, `xmlwriter`, `zip`
- PHP extensions (recommended for shared/staging runtime, not forced in CI):
  `pdo_pgsql` / `pgsql` (Postgres SoT), `redis` (cache/queue/locks)
- CI extensions: see `.github/workflows/ci.yml` (sqlite for tests + same core set)
- Laravel: 13
- Database: configured Laravel connection; prefer PostgreSQL in shared/staging;
  tests may use SQLite in memory
- Authentication: Laravel Sanctum for first-party Nuxt (cookie + CSRF)
- Authorization: `spatie/laravel-permission`
- Audit trail: `spatie/laravel-activitylog`
- Spreadsheets: `maatwebsite/excel` (pulls `phpoffice/phpspreadsheet`)
- Payments: Midtrans **Core API** (not Snap) via `midtrans/midtrans-php` +
  `config/midtrans.php` / `App\Services\Payment\MidtransConfigurator`
  (gateway facts only; Actions decide). Prefer `Midtrans\CoreApi`.
- Agent tooling (dev): `laravel/boost` (`boost.json`, MCP, skills under `.claude/skills`)
- Optional backlog: `../docs/optional-dependencies.md`
- Timezone: `Asia/Jakarta`
- Tests: PHPUnit via `php artisan test`
- Formatting: Laravel Pint

Do not run `composer install`, `composer update`, `composer require`, or
`npm install/update` unless the user explicitly asks. Dependency changes must
include the relevant manifest and lockfile updates.

The skeleton still ships a default `routes/web.php` welcome route. Product work
must move toward an **API-first** surface under `/api/v1`. Do not grow Blade as
the primary product UI.

## Bounded contexts

Organize new code by feature-oriented bounded contexts (modular monolith). A
context is a responsibility boundary inside this Laravel app, not a separate
deployable service:

| Context    | Typical ownership                                      |
| ---------- | ------------------------------------------------------ |
| Auth       | Sessions, Sanctum login/logout, credential changes     |
| User       | Super Admin/Admin/User, roles, permissions per user      |
| Campaign   | Programs/kampanye, publish state, fundraising goals    |
| Donation   | Donasi lifecycle and campaign allocation               |
| Donor      | Donatur identity and preferences (treat as PII)        |
| Payment    | Gateway intents, webhooks, settlement facts            |
| Content    | Public CMS-like pages and stories                      |
| Media      | Upload metadata; keep binaries out of git              |
| Dashboard  | Operator aggregates and reporting reads                |
| Audit      | Append-only mutation and auth events                   |

Contexts share the app, database, and technical layers. Not every context needs
a class in every layer. Keep cross-context coordination explicit in Actions or
Domain services — never by stuffing rules into controllers or Resources.

## Application structure

Grow toward this layout (create folders as features land):

```text
app/
├── Actions/                 # Write use cases (execute())
│   └── {Feature}/
├── Domain/                  # DTOs and transport-independent rules
│   └── {Feature}/
├── Enums/
├── Http/
│   ├── Controllers/Api/V1/  # Thin HTTP adapters by feature
│   ├── Requests/            # FormRequest validation by feature
│   └── Resources/           # Public JSON serialization by feature
├── Models/
├── Observers/
├── Services/                # Read/query services by feature
└── Providers/
routes/
└── api/
    └── v1/
        └── *.php            # Feature route files loaded from bootstrap
```

Namespaces must match paths under the `App\` PSR-4 mapping. Keep related
controllers, requests, resources, actions, and services in the same feature
folder. Do not dump new feature classes into a flat shared directory.

## Layer responsibilities

### Controllers

Controllers are HTTP adapters only. They may:

- receive a FormRequest;
- invoke an Action or query Service;
- return a `JsonResource`, collection, JSON response, or no-content;
- rely on route model binding and middleware.

Controllers must **not** contain database queries, transactions, nested sync
rules, authentication secret handling, or substantial business decisions.

### Form Requests

Put validation in `app/Http/Requests/<Feature>`. Pass `validated()` data into
Actions. Keep authorization consistent with route middleware; do not bypass
permission checks inside a request for convenience.

### Actions

Put write/command use cases in `app/Actions/<Feature>`:

- one clear responsibility;
- explicit `execute()` method;
- typed models or validated arrays;
- own transaction boundaries when writing multiple related records;
- return a meaningful model/result.

Reuse an existing Action before adding another abstraction. Move reusable
domain rules into `app/Domain`.

### Domain

Use `app/Domain` for rules independent of HTTP. Domain code must not depend on
controllers, requests, resources, or route middleware.

### Query Services

Put reusable reads in `app/Services/<Feature>`. Services may build Eloquent
queries, filters, eager loads, and paginators. They must not serialize HTTP
responses. Prevent N+1 by eager-loading what Resources need.

### Models

Models own persistence, relations, casts, fillable/guarded, and small
persistence helpers. Do not turn models into application services. Hide
passwords and other secrets with `$hidden` / casts.

### Resources

All public API serialization belongs in `app/Http/Resources/<Feature>`. Keep
field names stable unless the contract intentionally changes. Use
`whenLoaded()` for optional relations; never trigger hidden queries from a
Resource.

## API and authentication

- Prefer `/api/v1/...` for product endpoints.
- Use Sanctum for first-party Nuxt; keep login throttled.
- Enforce authorization server-side (policies, gates, permission middleware).
- Never expose passwords, tokens, gateway secrets, or full card/bank payloads
  in Resources, logs, exceptions, or test output.
- Webhooks must verify signatures and stay idempotent; Laravel decides business
  outcomes from gateway facts.
- Audit mutations and auth events; do not audit ordinary GETs. Audit history is
  append-only and must never store secret values.

## Database and seeders

- Add new migrations for schema changes; do not edit migrations that may already
  have run elsewhere.
- Add indexes and foreign keys when access patterns require them.
- Keep seeders idempotent for demo/reference data.
- Use factories/seeders for tests instead of huge inline model construction.
- Real donor/donation/payment dumps belong only in
  `storage/app/private/` (gitignored). Never commit them.
- Anonymize all fixtures and seeders: `Sample…` / `Test…` / Faker only.
- Demo seeders must refuse `production` unless there is a documented bootstrap
  exception. Bootstrap passwords come from env/config.

## Sensitive data

Follow root `../AGENTS.md` → Keep It Out of Git.

- Private path: `storage/app/private/`
- Run `bash ../scripts/check-sensitive-paths.sh` from repo root when touching
  data, seed, or test fixtures
- Agents must not open or print live `.env`, SSH keys, or payment credential JSON

## Testing

Prefer feature tests for HTTP-reachable behavior; unit tests only for
framework-independent domain logic. Cover authorization, validation failures,
response shape, and important persistence effects.

Useful commands from `backend/`:

```powershell
php artisan test
php artisan test --testsuite=Feature
vendor/bin/pint --test
php artisan route:list --path=api/v1
```

Use `RefreshDatabase` for tests that write. Keep tests isolated from the local
dev database and existing sessions.

## Code style

- Follow Laravel and existing repository naming conventions.
- Prefer strict, explicit types and constructor injection.
- Use early returns for authorization/validation clarity.
- Prefer framework features over one-off utilities.
- Avoid broad `catch`, silent fallbacks, untyped public arrays, and drive-by
  refactors outside the requested change.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
