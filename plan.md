# Laravel upgrade plan: 8.83 to 12

Written 2026-12-24 against `dev` at `8f36067` (after PRs 460, 454, 255 and 233 were merged).

## Summary

- **Target Laravel 12** (12.74 or later), decided 2026-12-24. It clears every open advisory. It needs PHP 8.3 because of the new two-factor package, and CI and the Dockerfile already use 8.3.
- **Laravel 12 stops getting security fixes on 2027-02-24.** Advisories published after that will stay open until the app moves to 13, which is covered until 2028-03-17. See "Later: Laravel 13".
- **No earlier version clears the advisories.** Stopping at 9, 10 or 11 leaves 35 to 40 open, so those versions are waypoints, not places to rest.
- **Do most of the package work on Laravel 8 first**, in small PRs that can each be deployed. Then jump 8 to 10, move to Livewire 3, and jump 10 to 12.
- **The biggest risk is two-factor login.** The replacement package does not hook into login, and it cannot read the secrets stored today. Both problems were reproduced on the old `laravel-10-migration` branch. See step 2.
- **CI cannot see MySQL problems**, because it runs on SQLite only. Step 0 fixes that before anything else changes.

### Advisories left at each stage

From `composer audit` on trial lockfiles. The "today" row was measured just before PRs 255 and 233 were merged; neither changes the packages listed.

| Stage | Framework in lockfile | Advisories | Where |
|---|---|---|---|
| Today | 8.83.29 | 41 | framework 36, carbon 2, flysystem 1, serializable-closure 1, php-jwt 1 |
| Step 1 done | 8.x | 40 | framework 36, carbon 2, flysystem 1, serializable-closure 1 |
| Laravel 9 | 9.x | 40 | framework 37, carbon 2, serializable-closure 1 |
| Laravel 10 | 10.x | 38 | framework 35, carbon 2, serializable-closure 1 |
| Laravel 11 | 11.x | 35 | framework 35 |
| Laravel 12 | 12.78.0 | **0** | |
| Laravel 13 | 13.49.0 | **0** | |

### Why these jumps

| Jump | Reason |
|---|---|
| 8 to 10, skipping 9 | Laravel 9 fixes nothing, and `tabuna/breadcrumbs`, `rappasoft/lockout` and `laragear/two-factor` would each need an extra version just for it. Apply both upgrade guides in one PR. |
| Stop at 10 | Livewire 2 supports Laravel 7 to 10 and Livewire 3 supports 10 to 13. Version 10 is the only one where the switch can be its own PR. |
| 10 to 12, skipping 11 | Every package that supports 12 here can be reached directly, and 11 still has 35 advisories. |
| Stop at 12 | 12 is the first version with no open advisories. |

## Blocking packages

`composer why-not` was run for 9, 10, 11 and 12, then full dependency sets were resolved for 8 to 13 with PHP 8.3.

| Package | Locked | Blocks | Action | Step |
|---|---|---|---|---|
| `arcanedev/log-viewer` | 8.3 | 9+ | Replace with `opcodesio/log-viewer` ^3.24 (supports 8 to 13) | 1 |
| `facade/ignition` | 2.17 | 9+ | Remove; the framework has its own error page | 1 |
| `langleyfoxall/laravel-nist-password-rules` | 6.1 | 10+ | Replace with Laravel's `Password` rule. Newer releases claim support, but need versions of a dependency that Composer cannot find | 1 |
| `spatie/laravel-permission` | 5.11 | 11+ | ^6.25 (supports 8 to 13) | 1 |
| `jamesmills/laravel-timezone` | 1.13 | 11+ | Replace with a small in-app helper; no release supports 11 | 1 |
| `laravelcollective/html` | 6.4 | 11+ | Replace with an in-app `Form` class; abandoned | 1 |
| `rappasoft/laravel-livewire-tables` | 1.25 | 10+ | ^2.15 on Laravel 8, then ^3.10 with Livewire 3 | 1, 3 |
| `darkghosthunter/laraguard` | 3.0 | 9+ | Replace with `laragear/two-factor` ^2.1, then ^4.1 | 2, 4 |
| `fruitcake/laravel-cors` | 3.0 | 10+ | Remove; built in as `Illuminate\Http\Middleware\HandleCors` | 2 |
| `rappasoft/lockout` | 3.0 | 9+ | ^5.0, then ^6.1 | 2, 4 |
| `tabuna/breadcrumbs` | 2.4 | 9+ | ^4.4 | 2 |
| `laravel/sanctum` | 2.15 | 10+ | ^3.3, then ^4.0 | 2, 4 |
| `laravel/ui` | 3.4 | 10+ | ^4.0 | 2 |
| `livewire/livewire` | 2.12 | 11+ | ^3.8 (4.x exists; leave it for later) | 3 |
| `doctrine/dbal` | 3.10 | | Remove when leaving 10; Laravel 11+ does not use it | 4 |

Already done: `spatie/laravel-activitylog` 4.12 and `intervention/image` 3.11 are on `dev`.

SwiftMailer needs no code changes. Nothing in `app/` or `config/` uses its classes.

## Step 0: safety net (Laravel 8)

No dependency changes.

- [ ] Add a CI job that runs migrations, seeders and Feature tests on MySQL 8.0, next to the SQLite job.
- [ ] Turn the Unit suite back on in `phpunit.xml` and fix the three failing files. One, `ExpandableTaxonomyInfoTest`, tests a class that no longer exists; the current one is `ExpandableInfoCard`.
- [ ] Add the missing tests that later steps depend on:

| Test | Proves |
|---|---|
| Login with 2FA on and no code leaves the user a guest | 2FA is enforced |
| Login with a valid code, and with a recovery code | 2FA still works |
| Enable and disable 2FA from the account page | TOTP rule and Livewire component |
| Each of the 19 tables renders with a row, filters, sorts and searches | Table rewrites |
| `SendEmailJob` sends with the right to, cc, bcc, reply-to and subject | Mailer change |
| A password older than the limit redirects to `/password/expired` | Carbon 3 change |
| HTML snapshot of each `Form::` method used | Form replacement |

- [ ] Confirm the PHP version on the production and dev servers. It must be 8.3 or later before step 4.

**Risk:** the MySQL job may expose existing bugs. Fix them here rather than during an upgrade.

## Step 1: swap packages on Laravel 8

One PR each. Start 1f early, because release 4.0.0 waits for it; the others can go in any order. The full set resolves together on Laravel 8.

### 1a. Log viewer

- Code: `config/log-viewer.php`, `resources/views/vendor/log-viewer/` (delete), links in `backend/includes/sidebar.blade.php:62-65` and `backend/dashboard.blade.php:169`.
- Keep the `admin/log-viewer` path and the `web`, `admin`, `is_super_admin` middleware.
- Tests: none today. Add one for a super admin (200) and one for a normal user (refused).
- Risk: logs exposed if the middleware is not carried over.

### 1b. Permissions 6

- Code: `app/Http/Kernel.php:85-86` (namespace `Middlewares` becomes `Middleware`), `Role`, `Permission` and `User` models, `config/permission.php`, seeders.
- Tests: `Backend/Role/*`, `Backend/User/*`, tenant access tests.
- Risk: stale permission cache. Run `php artisan permission:cache-reset` on deploy.

### 1c. Password rules

- Code: `RegisterController`, `ResetPasswordController`, `LoginController`, `StoreUserRequest`, `UpdateUserPasswordRequest`, `UpdatePasswordRequest`.
- Use `required`, `string`, `confirmed`, `max:100` and `Password::min(8)->uncompromised()`. Login only needs `required`, `string`, `max:100`. Keep the `UnusedPassword` rule.
- This drops the checks for sequences, dictionary words and the user's own details. The breach check covers many of those cases.
- Do not copy the old branch's rule: it also demands mixed case, numbers and symbols, which is a policy change.
- Fake `api.pwnedpasswords.com` with `Http::fake()` in tests. On the old branch, tests called the live service and hit timeouts of 10 to 30 seconds.
- Tests: `RegistrationTest`, `ResetPasswordTest`, `ChangePasswordTest`, `ChangeUserPasswordTest`, `CreateUserTest`.

### 1d. Timezone helper

- Code: `app/Helpers/Global/TimezoneHelper.php`, `config/timezone.php`, `config/geoip.php`, and `@displayDate` or `timezone()->convertToLocal()` in the account, user and 2FA views.
- Write one small class with `convertToLocal()` and register the `@displayDate` directive in `BladeServiceProvider`.
- The package also looks up a user's timezone from their IP at login. The plan drops that lookup and `torann/geoip`; users keep their stored value.
- Tests: `UserAccountTest`, `ListUserTest`, plus one for the date format.

### 1e. Form builder and Ignition

- Remove `facade/ignition`.
- Add an in-app `Form` class so the 35 views that call `Form::` stay unchanged. `spatie/laravel-html` has a different API and would mean rewriting all of them.
- Start from `app/Support/Html/FormBuilder.php` on `laravel-10-migration`, then fix these gaps:
  - labels are not escaped, but the current package escapes them, so this could allow HTML injection
  - `Form::url` is missing (used in `taxonomy-term-metadata.blade.php:155`)
  - `Form::open` ignores `id` and any other extra attributes
  - `Form::label` requires a value, and `Form::select` does not handle array selections
- Tests: the snapshots from step 0, plus the create, edit and delete tests per module.
- Risk: old input or selected options lost on edit forms. Compare the HTML before and after the swap.

### 1f. Livewire tables 2

- Code: 19 table classes in `app/Http/Livewire/Backend/`, `PersistentStateDataTable`, 262 `x-livewire-tables` cell and row tags in row views, `config/livewire-tables.php`.
- API changes: `query()` becomes `builder()`, `getFilter()` becomes `getAppliedFilterWithValue()`, `Filter::make()->select()` becomes `SelectFilter`, table properties move to `configure()`, and row views become column formatters.
- Rewrite `PersistentStateDataTable` so filters, page and page size are still remembered in the cookie.
- Tests: the new table tests, plus the existing list-page tests.
- Risk: the largest UI change in the plan. Doing it here keeps it apart from the framework and Livewire upgrades, and most of the code carries over to version 3.

## Step 2: Laravel 8 to 10

Target set: `laravel/framework` ^10.50, `laragear/two-factor` ^2.1, `rappasoft/lockout` ^5.0, `tabuna/breadcrumbs` ^4.4, `laravel/sanctum` ^3.3, `laravel/ui` ^4.0, `nunomaduro/collision` ^7.12, `phpunit/phpunit` ^10.5, `brianium/paratest` ^7.4, `php` ^8.1.

**Composer setting:** Composer 2.9 refuses Laravel 10 because of its advisories, and with `minimum-stability: dev` it silently installs `10.x-dev` instead. Set `minimum-stability` to `stable`, and set `audit.block-insecure` to `false` for this step and step 3 only.

### Two-factor login

Do all three parts in the same release.

1. **Enforce the code at login.** Laraguard listens to login events. The new package does not, so the `attempt()` call in `LoginController` must become `Auth2FA::attempt()`. Without it, a user with 2FA enabled logs in with only a password. This happened when tested on the old branch.
2. **Convert stored data.** Laraguard 3 stores secrets as plain text, and the new package expects encrypted values. An old row fails with `DecryptException: The payload is invalid`. Write a migration that:
   - changes `shared_secret` to `text` (an encrypted secret is 256 characters and the column holds 255)
   - changes `recovery_codes` from `json` to `text` (encrypted text is not valid JSON, so MySQL would reject it)
   - encrypts existing values, and skips rows already encrypted
   - reverses all of this in `down()`
3. **Update the rest.** The second login request carries only the code, so `validateLogin()` must not require email, password or captcha then. Rename the `totp_code` rule to `totp` in `DisableTwoFactorAuthenticationRequest`. Replace `views/vendor/laraguard/auth.blade.php` with the new package's login view.

Changing `APP_KEY` after this makes stored 2FA secrets unreadable. Add that to the deployment notes.

### Other changes

- [ ] `Kernel.php`: use the built-in `HandleCors`, and replace `CheckForMaintenanceMode` with `PreventRequestsDuringMaintenance`.
- [ ] `User` and `Announcement`: move `$dates` into `$casts`, because Laravel 10 ignores `$dates`. On `User`, `password_changed_at` appears only in `$dates`.
- [ ] `Authenticate` and `CustomRequirePassword`: match the new method signatures.
- [ ] Flysystem 3: check missing-file and failed-write handling in `GalleryService`, `ArticleContentImageService`, `TaxonomyFileController` and the backup commands.
- [ ] Mail: send a real message through the production SMTP settings. The `array` mailer in tests does not exercise the new transport.
- [ ] Sanctum 3: add the `expires_at` column to `personal_access_tokens`.
- [ ] Convert `phpunit.xml` to the PHPUnit 10 format.
- [ ] Discord logging: check one message arrives, since Monolog moves from 2 to 3.

**Tests:** all of `Feature/Frontend`, `Backend/User`, `Gallery`, `TaxonomyFile`, `EmailApiTest`, and the new 2FA and mail tests on MySQL.

**Main risks:** 2FA bypass or lockout, mail delivery, file storage.

## Step 3: Livewire 3 and tables 3 (Laravel 10)

Target set: `livewire/livewire` ^3.8, `rappasoft/laravel-livewire-tables` ^3.10. Run `php artisan livewire:upgrade`, then review by hand.

- [ ] Keep `App\Http\Livewire` as the class namespace in `config/livewire.php`, so no classes move.
- [ ] `emit()` becomes `dispatch()` with named arguments in `EditCourses`, `PrerequisiteSelector` and `SearchableDropdown`. Update the matching `$listeners` and any JavaScript listeners.
- [ ] `wire:model` no longer updates live. The program, curriculum and semester selects in the course forms need `wire:model.live`. `.lazy` becomes `.blur`, `.defer` is dropped, and `.debounce` becomes `.live.debounce`.
- [ ] Remove `Alpine.start()` from `resources/js/backend/app.js`. Livewire 3 includes Alpine, and two copies break the page. Register the auto-animate plugin on `alpine:init`.
- [ ] Move the 19 tables from version 2 to 3.

**Tests:** `CourseTest` (four component tests), the 2FA component test and the table tests. PHP tests cannot catch Alpine or `wire:model` mistakes, so check these by hand in a browser: course create and edit, prerequisite search, taxonomy metadata, the rich text editor, enabling 2FA, and every list page.

**Main risk:** forms that look right but do not save or refresh.

## Step 4: Laravel 10 to 12

Target set: `laravel/framework` ^12.74, `laragear/two-factor` ^4.1, `laravel/sanctum` ^4.0, `rappasoft/lockout` ^6.0, `nunomaduro/collision` ^8.0, `phpunit/phpunit` ^11.5, `barryvdh/laravel-ide-helper` ^3.0, `php` ^8.3. Remove `doctrine/dbal`, and restore Composer's advisory blocking.

- [ ] `AppServiceProvider`: delete the `getDoctrineConnection()` block. Laravel 11 removed the method, so the app fails to boot on MySQL while SQLite tests still pass. Also delete `app/DBAL/` and the `dbal` section of `config/database.php`.
- [ ] `PasswordExpires.php:26`: Carbon 3 returns signed differences, so `now()->diffInDays($past)` is negative and passwords would never expire. Use `$password_changed_at->diffInDays(now())`.
- [ ] Column changes now drop any attribute that is not repeated. Check the four migrations that use `->change()` by comparing a fresh MySQL schema before and after.
- [ ] `config/sanctum.php`: rename the middleware keys for version 4.
- [ ] `config/mail.php`: compare the SMTP block with the Laravel 12 default (which uses `scheme`, not `encryption`), then send another real message.
- [ ] Keep the existing `Kernel`, `Handler` and provider files. Laravel 12 still supports them, and restructuring adds risk without benefit.
- [ ] Add `rehash_on_login` to `config/hashing.php` and decide its value. The current bcrypt cost of 10 comes from the app's own config, so nothing is rehashed unless that changes.

**Tests:** full suite on both databases, especially `PasswordExpirationTest`, `LoginTest` and the 2FA tests. Finish with `composer audit`, which should report nothing.

**Main risk:** failures that only appear on MySQL.

## Later: Laravel 13

Not part of this upgrade. These notes are kept because Laravel 12 support ends soon. The step 4 packages already support 13, except those listed here.

Target set: `laravel/framework` ^13.0, `laravel/tinker` ^3.0, `phpunit/phpunit` ^12.5, `barryvdh/laravel-debugbar` ^4.0.

- [ ] Rename `VerifyCsrfToken` to `PreventRequestForgery`. It now also checks the request origin, so test social login, the email API and forms on every tenant domain.
- [ ] Leave `serializable_classes` out of `config/cache.php`, or list the classes. `Course`, `TaxonomyTerm` and `TenantResolver` cache values that may contain objects.
- [ ] PHPUnit 12 ignores `/** @test */` comments. Convert them to `#[Test]` attributes, then confirm the test count has not dropped.
- [ ] `CACHE_PREFIX` already has a value in config. Confirm the session cookie name does not change, or everyone is logged out.

**Tests:** full suite, plus manual login through Google and through a tenant domain.

## Reuse from the old branches

`laravel-10-migration` (April 2026, one commit, 44 commits behind `dev` before today's merges) is the only useful one. Copy pieces from it; do not merge it. I ran its tests on PHP 8.5: most pass, but four list pages return a 500 error.

| Piece | Verdict |
|---|---|
| 11 table classes | Good starting point for steps 1f and 3. Courses, semesters, taxonomies and taxonomy files fail, because action columns have no database column and edit links lose the record id. Eight newer tables are not covered. |
| `PersistentStateDataTable` | Do not reuse; it dropped the saved filters. |
| `FormBuilder` and `Form` facade | Reuse with the fixes in 1e. |
| `Kernel.php`, maintenance, `Authenticate`, `CustomRequirePassword` | Reuse in step 2. |
| Alpine changes in `resources/js/backend/app.js` | Reuse in step 3. |
| `phpunit.xml` | Reuse in step 2. |
| Two-factor changes | Reuse the `User` model imports only. Login is unsafe and there is no data migration. |
| Password rules | Do not reuse as written; see 1c. |
| Activity log trait and migration | Not needed; `dev` already has its own. |

`laravel-10-update` (October 2024) and `laravel-10-2025-dec` (the same work plus a merge from `main`) are 64 commits behind and target the same version. I compared them only by history and file list and saw no reason to use them.

## Working alongside release 4.0.0

Decided 2026-12-24: the table rewrite (step 1f) lands on `dev` before release 4.0.0 merges.

- [ ] Merge 1f into `dev`, then merge `dev` into `release-4.0.0`. That branch has no commits of its own yet and is 41 behind `dev`, so this is a fast-forward today.
- [ ] Update the open PRs after that, and rewrite their tables for version 2 before merging. Version 1 tables will not work once 1f is in.

| PR | Base | Tables to rewrite |
|---|---|---|
| 457 | `release-4.0.0` | `InventoryItemTable`, `InventoryTypeTable`; it also changes `PortalAppTable`, which 1f rewrites |
| 458 | the PR 457 branch | `InventoryLocationTable` |
| 455 | `dev` | `ProfilesTable` |
| 453 | `dev` | `ProfilesTable`, `MyProfilesTable` |

- PR 455 also changes `composer.json` and `SearchableDropdown`, so expect conflicts in steps 1 and 3.
- Avoid adding new version 1 tables once 1f starts.

## Release and rollback

- Release after step 1, after steps 2 and 3, and after step 4. Steps 2 and 3 can share a release, since Laravel 10 gains nothing on its own.
- Rehearse each release on the dev server with a copy of production data. `deploy-prod.sh` already backs up before updating.
- For step 2, test one account with 2FA enabled, both before and after rolling back.
- Clear config, route, view and permission caches on each release. Let the queue empty first, because jobs queued by the old version may not load in the new one.

## Decisions

Made:

- Stop at Laravel 12.
- Do the table rewrite (1f) before release 4.0.0 merges.

Still needed:

1. Is it fine to stop detecting timezones from IP addresses? Recommended: yes.
2. Is "at least 8 characters and not in a known breach" an acceptable password policy? Recommended: yes.

## What was not checked

- No upgraded version of current `dev` has been run. The dependency sets resolve, but the code changes above come from reading the code, the upgrade guides and the old branch.
- Production PHP version, MySQL version and the number of users with 2FA are unknown.
- The advisory counts come from Composer and will not match GitHub's alert count exactly.

## Separate bug found

`app/Jobs/SendEmailJob.php` passes a callback to `Mail::to()->send()`, which accepts only one argument, so the callback never runs. The `from` address given to the email API is ignored, and `provider_message_id` is always empty. This exists today and deserves its own fix.

Issue 431 lists only JavaScript packages (Vue 2, popper.js, Babel), so this plan does not close it.
