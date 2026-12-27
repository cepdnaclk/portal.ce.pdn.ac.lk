# Repository Guidelines

## Stack

- PHP 8.3+, Laravel 12, Livewire 3, `rappasoft/laravel-livewire-tables` 3, PHPUnit 11, Vue 3, and Laravel Mix 6.
- The app keeps the pre-Laravel 11 layout on purpose: register middleware in `app/Http/Kernel.php` and providers in `config/app.php`, not in `bootstrap/app.php`.

## Project Structure & Module Organization

- `app/` contains domain services, HTTP controllers, and console commands; place new logic beside its domain peers to reuse policies.
- Livewire components stay in `app/Http/Livewire` (set in `config/livewire.php`), not the Livewire 3 default `app/Livewire`. Shared table code is in `app/Http/Livewire/Components`.
- `app/Support` holds in-app replacements for removed packages: the `Form` facade and `FormBuilder`, and the `Timezone` helper behind `@displayDate`. Extend these instead of adding a package.
- UI assets live in `resources/js` (Vue 3) and `resources/sass`; Blade layouts in `resources/views` compile to `public/` via Laravel Mix.
- Register routes under `routes/frontend`, `routes/backend`, `routes/intranet`, or the shared `web.php`/`api.php`; store database artifacts in `database/` and ops helpers in `scripts/`.

## Build, Test, and Development Commands

- `composer install` and `pnpm install` bootstrap PHP and node dependencies; favor pnpm to respect the checked-in lockfile.
- `pnpm run dev` builds assets once, while `pnpm run watch` auto-recompiles during Vue or Sass edits.
- `php artisan serve --host=0.0.0.0 --port=8000` exposes the app locally; reset data with `php artisan migrate:fresh --seed` when features depend on seeded roles.

## Coding Style & Naming Conventions

- PHP uses 2-space indentation, otherwise PSR-12 style, with PascalCase class names under `App\`.
- Do not run `composer format` across the repo: there is no php-cs-fixer config, so its defaults re-indent files to 4 spaces. Match the surrounding code instead.
- JavaScript follows `.prettierrc.json` (tabWidth 4, single quotes, no semicolons, trailingComma `es5`); store Vue components using kebab-case filenames.
- Name controllers, policies, and route aliases after their feature area (e.g., `TaxonomyPageController`, routes `taxonomy.pages.*`) to stay aligned with the REST matrix in `README.md`.

## Livewire & Alpine

- New data tables extend `PersistentStateDataTable`, which saves search, filters, page size, and page in a cookie. Call `parent::configure()` first, then set page sizes with `setPerPageAccepted()` and `setDefaultPerPage()`.
- Use `wire:model.live` when the server must react to each change; plain `wire:model` waits for the next action. Send events with `dispatch()` and named arguments, not `emit()`.
- Never import or start Alpine in `resources/js`: Livewire ships it, and a second copy breaks the page. Register plugins on `alpine:init`, as in `resources/js/backend/app.js`.
- PHP tests do not catch `wire:model` or Alpine mistakes, so check changed forms and tables in a browser.

## Testing Guidelines

- `composer test` runs the parallel PHPUnit suite; prefer `php artisan test` for focused or serialized database runs.
- `composer test-coverage` produces HTML results in `coverage/`; share highlights when modifying `app/Domains` or security-sensitive middleware.
- Tests use in-memory SQLite by default and need no manual migration. `tests/TestCase.php` migrates and seeds, and refuses any database that is not `:memory:` or named `*_test`.
- CI runs the full suite on SQLite and the Feature suite on MySQL 8.0. For migrations or raw SQL, also run `php artisan test --testsuite=Feature` with `DB_CONNECTION=mysql` and a `*_test` database.
- `TestCase` fakes the breached-password service and turns off the password-confirmation and 2FA-status middleware; tests of those must opt back in.
- Keep test classes within `tests/Feature` or `tests/Unit` with a `Test` suffix, and mark methods with `/** @test */` like the existing ones.

## Commit & Pull Request Guidelines

- Write imperative messages (`Add taxonomy audit logging`) and append issue or PR references as `(#123)` to mirror the existing history style.
- Prefix urgent production fixes with `hotfix:` or `[Hotfix]`, and title release branches as `Release x.y.z` to match tagging.
- PRs should describe user impact, call out required seeders or scripts, include UI screenshots when relevant, and wait for Laravel CI plus Codecov.

## Security & Configuration Tips

- Never change `APP_KEY` on a deployed site: stored 2FA secrets are encrypted with it. See the rollback notes in `README.md` before reverting a release.
- Password login must go through `TwoFactorLoginHelper` as in `LoginController::attemptLogin()`; a plain `Auth::attempt()` skips the 2FA code, and the `Auth2FA` facade keeps a stale request. See `docs/features/authentication.md`.
- Validate new passwords with `Password::defaults()`, set in `AppServiceProvider`, rather than per-form rules.
- When a migration uses `->change()`, repeat every attribute the column should keep; Laravel 11+ drops the ones left out.
- Carbon 3 `diffIn*()` results are signed floats, so call them from the earlier date: `$past->diffInDays(now())`.
- Copy `.env.example` to `.env`, keep secrets out of Git, and refresh keys with `php artisan key:generate` during new setups.
- Run `php artisan storage:link` after cloning and execute deployment helpers from `scripts/` (with `sudo` when noted) to keep automation reliable.
