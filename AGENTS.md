# AGENTS.md

## Strict Scope & Anti-Guessing Rules

These rules take priority over generic defaults for every task in this repository:

1. **Only do what was explicitly requested**:
   - Do not add unrequested features, extra UI sections (e.g. mobile banners, badges, marketing cards, stats), or refactors outside the exact target the user asked for.
   - Do not edit unrelated files or adjust spacing/layout in sibling pages unless explicitly requested or strictly required to fix a syntax/runtime break caused by the requested change.
2. **Ask before expanding scope or guessing**:
   - If the request is specific and narrow (e.g. changing a style, fixing a known bug, editing a named section), execute directly.
   - If the request is open-ended, ambiguous, or involves design/behavior choices, clarify with the user first (or run `/grill-me`) before writing code.
   - Ask for confirmation before creating new asset files (images/icons) or new components that were not explicitly requested.
3. **Preserve existing CMS & dynamic behavior**:
   - Any element already driven by CMS settings or database data (`setting.title`, `setting.logo`, `setting.icon`, `setting.favicon`, `setting.footer_description`, etc.) must always render that CMS value as-is.
   - Never hardcode overrides or add silent exceptions for default values (such as `/favicon.svg`) without explicit user approval.
   - Never invent placeholder marketing copy, fake metrics, or extra badges unless requested.
4. **Scoped formatting & testing**:
   - Run formatters/linters (`pint`, `prettier`, `eslint`) only on files touched by the task.
   - Pure UI/styling edits only require lint/typecheck verification unless the user asks for tests; backend/business logic changes still require Pest tests.
5. **Immediate localhost sync (refresh-ready after every change)**:
   - Before finishing any code, asset, view, config, route, or schema change, automatically run the required rebuild, cache-clear, and sync commands so the user only needs to refresh `localhost` (overrides the default "Ask them" Frontend Bundling note below).
   - **Frontend / CSS / Blade / Wayfinder / routes**: run `npm run build` (or `npm run build:ssr` when SSR is enabled) whenever Vite dev HMR (`public/hot`) is not actively serving, so `public/build` and Wayfinder outputs are immediately updated.
   - **Laravel config, `.env`, routes, views, or cached data (`settings`, `menus`, `auth`, `Cache::`)**: run `php artisan optimize:clear` (plus `php artisan queue:restart` for queued job/listener changes and `composer dump-autoload` for autoload/helper changes).
   - **Database migrations / seeders**: run `php artisan migrate` (and a specific updated seeder when explicitly requested); never run destructive commands (`migrate:fresh`, `db:wipe`) without explicit user approval.
   - **Runtime check**: run Artisan/Composer in the active runtime (host PHP or `docker compose exec app ...`); if a required update command fails or cannot run in the current shell, report the exact blocker and command instead of claiming `localhost` is updated.
6. **Deferred, unified, and safe cPanel production sync (never patch mid-batch or delete live build blindly)**:
   - Production runs on cPanel at `~/ggstore_app` (Laravel app) and `~/public_html` (web root), with PHP `/usr/local/bin/php` and `proc_open` disabled.
   - **Do NOT automatically output cPanel production patch commands after each individual feature/edit or across parallel sessions**: sync `localhost` first (Rule 5), verify locally, and **wait until all requested features/changes are finished and the user explicitly asks to sync/deploy to production cPanel** (if a single task finishes and more changes might follow, ask first whether the user wants to sync to production now or continue adding changes before generating one unified sync).
   - **One unified, synced release**: when the user asks to sync to production, gather **all** backend and frontend changes completed since the last production sync (including changes made in other sessions), verify tests and a single fresh `npm run build` containing every change, and generate **one** consolidated, idempotent sync command so changes never conflict.
   - **Formatting for cPanel Web Terminal paste safety**: always format terminal commands as **single-line commands chained with `&&` and NO `#` comment lines** (cPanel's web terminal can collapse newlines on paste and swallow commands after `#`).
   - **Backend PHP / Blade / config / route / migration edits**: provide a safe, idempotent single-line `php -r` script (full verified compressed payloads or exact-count verified patches), run `/usr/local/bin/php -l` on every touched PHP file, run `php artisan migrate --force --no-interaction` when migrations were added, and finish with `php artisan optimize:clear && php artisan optimize`.
   - **Composer changes**: always use `composer install --no-dev --optimize-autoloader --no-scripts --no-interaction && php artisan package:discover --ansi` because `proc_open` is disabled on cPanel.
   - **Zero manual file upload & zero repeated `.zip` generation (terminal-only sync)**:
     - **NEVER** create or regenerate `.zip` archives (`build.zip`, `build_update.zip`, etc.) on every change and **NEVER** instruct the user to manually upload files/folders via cPanel File Manager (repeated zip packaging wastes RAM/disk and breaks the terminal-only workflow).
     - Sync production **directly via cPanel Terminal** via Git (`https://github.com/NETKING77/webtopup`, branch `master`, with `public/build/` tracked in Git): build & `git push` locally once all requested changes are complete, then run `cd ~/ggstore_app && bash cpanel/update-cpanel.sh` in cPanel Terminal (supports both `git` and `curl`+`tar` fallback, conditional `composer install --no-scripts`, atomic `public/build/` swap, `migrate --force`, and `optimize:clear && optimize`).
     - If frontend assets (`public/build/`) changed and a terminal-native transport (`git` remote / `curl` release / server `npm`) is not configured yet, **do NOT create a `.zip` or emit a destructive `rm -rf build && unzip` command** — report the blocker clearly and set up/use the terminal-only sync channel instead.
   - **Frontend (`public/build/`) atomic swap — NEVER `rm -rf ~/public_html/build` before validating the replacement**:
     - Never delete `~/public_html/build` before confirming the replacement directory exists and contains a valid `manifest.json` (deleting `build/` prematurely causes immediate `500 | SERVER ERROR`).
     - Always stage into a temporary folder (`~/public_html/_build_new`), validate `manifest.json` (valid JSON + required entrypoints), and only then atomically swap (`build` -> `_build_old`, `_build_new` -> `build`, cleanup `_build_old`).
     - Never overwrite `~/ggstore_app/.env` or `~/ggstore_app/storage/app/public/`.

## Agent skills

### Issue tracker

Local markdown files under `.scratch/<feature-slug>/`. See `docs/agents/issue-tracker.md`.

### Triage labels

Five default canonical triage labels (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`). See `docs/agents/triage-labels.md`.

### Domain docs

Single-context repo (`GLOSSARY.md` and `docs/adr/` at the repo root, created lazily). See `docs/agents/domain.md`.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.4
- inertiajs/inertia-laravel (INERTIA_LARAVEL) - v2
- laravel/fortify (FORTIFY) - v1
- laravel/framework (LARAVEL) - v12
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- laravel/socialite (SOCIALITE) - v5
- laravel/wayfinder (WAYFINDER) - v0
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- pestphp/pest (PEST) - v4
- phpunit/phpunit (PHPUNIT) - v12
- @inertiajs/vue3 (INERTIA_VUE) - v2
- tailwindcss (TAILWINDCSS) - v4
- vue (VUE) - v3
- @laravel/vite-plugin-wayfinder (WAYFINDER_VITE) - v0
- eslint (ESLINT) - v9
- prettier (PRETTIER) - v3

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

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

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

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

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v2

- Use all Inertia features from v1 and v2. Check the documentation before making changes to ensure the correct approach.
- New features: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.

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

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

## Laravel 12 Structure

- In Laravel 12, middleware are no longer registered in `app/Http/Kernel.php`.
- Middleware are configured declaratively in `bootstrap/app.php` using `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- The `app/Console/Kernel.php` file no longer exists; use `bootstrap/app.php` or `routes/console.php` for console configuration.
- Console commands in `app/Console/Commands/` are automatically available and do not require manual registration.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

=== spatie/laravel-medialibrary rules ===

## Media Library

- `spatie/laravel-medialibrary` associates files with Eloquent models, with support for collections, conversions, and responsive images.
- Always activate the `medialibrary-development` skill when working with media uploads, conversions, collections, responsive images, or any code that uses the `HasMedia` interface or `InteractsWithMedia` trait.

</laravel-boost-guidelines>
