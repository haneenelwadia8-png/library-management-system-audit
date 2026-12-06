# Assignment 4, Task 5 — Safe Test Environment Preparation

**Date:** 2026-12-06  
**Git baseline:** `main` at `202564689c7d7ded99a69fde06d754629ff753cd`

## Result

PHPUnit is configured to use an isolated SQLite in-memory database. Its test-process environment forcibly selects SQLite, sets the database name to `:memory:`, clears `DATABASE_URL`, enables SQLite foreign-key enforcement, and directs Laravel to a separate config-cache path. Laravel's effective configuration was bootstrapped under these forced settings, and a separate harmless PDO in-memory connection check passed. During preparation, no connection to the application's configured database was opened; the later baseline suite connected only to SQLite `:memory:`.

The PHPUnit XML was validated against the installed PHPUnit XSD. A sanitized parse confirmed the forced values:

| Setting | PHPUnit value | Verification |
|---|---|---|
| `APP_ENV` | `testing` | Forced in `phpunit.xml` |
| `DB_CONNECTION` | `sqlite` | Forced in `phpunit.xml` |
| `DB_DATABASE` | `:memory:` | Forced in `phpunit.xml` |
| `DATABASE_URL` | empty | Forced in `phpunit.xml` |
| `DB_FOREIGN_KEYS` | `true` | Forced in `phpunit.xml` |
| `APP_CONFIG_CACHE` | `bootstrap/cache/config.testing.php` | Forced; target did not exist at verification |

These settings prevent a normal PHPUnit run using this configuration from inheriting the `.env` database connection or loading the standard cached configuration. Effective Laravel configuration verification found the default driver is `sqlite`, the SQLite database is `:memory:`, every configured connection URL is empty, and no configured connection targets `library_system`. No `.env` contents or database credentials were printed. Do not bypass `phpunit.xml` (for example, with PHPUnit's no-configuration option).

## Runtime and SQLite compatibility

- All subsequent PHP checks used `C:\php84\php.exe`; it reports **PHP 8.4.27**. Required extensions checked include PDO, `pdo_sqlite`, `pdo_mysql`, `sqlite3`, OpenSSL, mbstring, tokenizer, XML/DOM, fileinfo, and ctype; all are loaded. PDO reports `mysql` and `sqlite` drivers. The SQLite library version is **3.53.4**.
- `C:\php84\php.exe C:\composer\composer.phar check-platform-reqs` completed successfully for all installed dependencies, including the project-required PHP version. No Composer packages were installed or changed.
- Migrations use standard Laravel schema operations. The books migration changes a column, and `doctrine/dbal` 3.10.2 is present to support schema alteration. SQLite column-order modifiers such as `after()` may be ignored. The baseline suite's `RefreshDatabase` setup completed without SQLite migration errors, providing runtime evidence that the migrations used by those tests are compatible with this environment.
- The borrow migration's `onDeleted('cascade')` spelling remains a known migration-definition issue from the database audit; it may omit the intended cascade action, but it does not by itself establish that SQLite cannot run the migration. It has not been changed here.

## Isolation limits and next safe steps

- A Laravel console-kernel bootstrap using the forced values from the schema-valid PHPUnit XML verified the effective config without printing credentials: default `sqlite`, database `:memory:`, no non-empty configured connection URLs, and no configured connection whose database is `library_system`. The isolated `PDO('sqlite::memory:')` check returned `SELECT 1`; `PRAGMA database_list` confirmed the main database has no backing file.
- The original `library_system` database was not contacted, modified, or inspected. No persistent database was created. Migrations were not run during environment preparation; the baseline suite later ran `RefreshDatabase` migrations only against SQLite `:memory:`.
- The baseline suite is recorded below. A dedicated disposable MySQL test database is a fallback only if SQLite migrations prove incompatible.
- If SQLite migration execution later proves incompatible, use a separately named, disposable MySQL test database—not `library_system`. Obtain explicit approval before creating that database or running migrations.

## Baseline PHPUnit run — Assignment 4, Task 5

**Run date:** 2026-12-06  
**Git baseline:** `202564689c7d7ded99a69fde06d754629ff753cd`  
**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml`

Immediately before the suite, the PHPUnit XML was schema-validated and Laravel was bootstrapped with its forced test environment. The effective default connection was `sqlite`, its database was `:memory:`, all configured connection URLs were empty, no configured connection targeted `library_system`, and the test-specific config-cache file was absent. The preflight passed without opening a database connection. PHPUnit then ran with the verified configuration.

| Result | Count / measurement |
|---|---:|
| Total tests | 32 |
| Passed | 22 |
| Failed | 3 |
| Skipped | 7 |
| Errored | 0 |
| Assertions | 44 |
| Execution time | 28.207 seconds |
| Peak memory | 56.00 MB |

### Failures

| Test | Actual failure | Cause established from source/log evidence |
|---|---|---|
| `AuthenticationTest::test_users_can_authenticate_using_the_login_screen` | Expected redirect `http://localhost/dashboard`; actual redirect `http://localhost/home`. | `RouteServiceProvider::HOME` is `/dashboard` (`app/Providers/RouteServiceProvider.php:20`) and the test asserts that value (`tests/Feature/AuthenticationTest.php:31`), while Fortify's configured successful-authentication destination is `/home` (`config/fortify.php:76`). This is an expectation/configuration mismatch. |
| `ExampleTest::test_the_application_returns_a_successful_response` | Expected HTTP 200; received HTTP 500. | The test does not use `RefreshDatabase` (`tests/Feature/ExampleTest.php:6-9`). The `/` action queries `Book::all()` (`app/Http/Controllers/HomeController.php:18-22`). The test log recorded `SQLSTATE[HY000]: General error: 1 no such table: books` for `select * from "books"` (`storage/logs/laravel.log:58,130`). The in-memory database for this test had no migrated `books` table. |
| `RegistrationTest::test_new_users_can_register` | `The user is not authenticated`. | The test posts name, email, password, confirmation, and terms but omits `phone` and `address` (`tests/Feature/RegistrationTest.php:37-50`). `CreateNewUser::create()` indexes `$input['phone']` at line 32 before it can create/log in the user (`app/Actions/Fortify/CreateNewUser.php:32-34`). The test log records `Undefined array key "phone"` (`storage/logs/laravel.log:204`). |

### Migration result and safety

No SQLite migration compatibility errors were reported during this suite. Tests using `RefreshDatabase` proceeded, so their in-memory schema setup completed; the homepage failure is attributable to that test not requesting database refresh/migration, not to a reported migration failure. The original MySQL database was not contacted. No application code, tests, dependencies, or configuration were changed during the baseline run; only this report was updated.

## Fix 1 — Unauthorized borrow-request cancellation

The same isolated SQLite configuration was rechecked before both focused test runs. Each preflight confirmed the effective default connection was SQLite `:memory:`, all connection URLs were empty, no configured database target was `library_system`, and the test-specific config cache was absent. No MySQL connection was opened.

### Before implementation

Added `BorrowRequestCancellationTest` with the expected secure behavior, then ran it against the original route/controller/view:

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml --filter BorrowRequestCancellationTest`

| Result | Count / measurement |
|---|---:|
| Total tests | 7 |
| Passed | 0 |
| Failed | 7 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 8 |
| Execution time | 2.549 seconds |
| Peak memory | 52.00 MB |

The guest GET regression case failed because its borrow row was absent after the request, confirming that the original public GET handler deleted it. All new DELETE expectations received HTTP 405 because the original route only accepted GET. The history page rendered an anchor rather than a CSRF-protected form.

### Implementation and after results

Changed cancellation to an authenticated DELETE endpoint, scoped the lookup by current user and `Applied` status, used `findOrFail()` for a safe 404, and replaced the history link with a POST form containing `@csrf` and `@method('DELETE')`.

The same focused command then passed:

| Result | Count / measurement |
|---|---:|
| Total tests | 7 |
| Passed | 7 |
| Failed | 0 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 21 |
| Execution time | 1.464 seconds |
| Peak memory | 48.00 MB |

Coverage verifies: guest GET does not mutate; guest DELETE redirects to login; an owner can cancel their own `Applied` request; a different user cannot cancel it; `Approved`, `Returned`, and `Rejected` requests remain unchanged; nonexistent IDs return 404; and the history form contains the DELETE override and CSRF field.

### Security recheck and changed files

- `routes/web.php:74` now exposes cancellation only as `DELETE` with `auth`; no cancellation GET route remains.
- `HomeController.php:79-86` scopes the query to `Auth::id()` and `Applied`, then uses `findOrFail()`. Non-owner, ineligible-status, and nonexistent IDs resolve to 404 without deletion.
- `book_history.blade.php:128-134` renders the cancellation form only for `Applied` entries, with method spoofing and a CSRF token.
- `RouteServiceProvider.php:36-37` places web routes in the `web` middleware group, and `Kernel.php:37` includes `VerifyCsrfToken`. Feature tests confirm the form fields; Laravel's testing environment bypasses CSRF token enforcement, so no claim is made that the test suite exercised rejection of an invalid token.
- Changed for Fix 1: `app/Http/Controllers/HomeController.php`, `routes/web.php`, `resources/views/home/book_history.blade.php`, `tests/Feature/BorrowRequestCancellationTest.php`, and this `docs/IMPROVEMENTS.md`.
- The full PHPUnit suite was not rerun; its original 32-test baseline above is preserved. No unrelated code, tests, dependencies, or configuration were changed for this fix.

## Fix 2 — Borrow status and inventory consistency

The effective test database was rechecked before running the pre-fix and post-fix tests: default `sqlite`, database `:memory:`, empty connection URLs, no configured connection targeting `library_system`, and no test-specific config cache. Each preflight passed without opening a database connection. All test commands used `C:\php84\php.exe`.

### Before implementation

Added `BorrowInventoryTransitionTest` and ran it against the implementation from before Fix 2:

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml --filter BorrowInventoryTransitionTest`

| Result | Count / measurement |
|---|---:|
| Total tests | 11 |
| Passed | 4 |
| Failed | 7 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 26 |
| Execution time | 1.819 seconds |
| Peak memory | 52.00 MB |

Observed failure messages showed stock/status conflicts returning `302` instead of `409`, missing requests returning `500` instead of `404`, and approval of a request canceled first returning `500`. Source inspection established the causes: old handlers accepted invalid transitions and adjusted inventory without a stock check; missing borrow rows were dereferenced; there were no transactions or row locks. The guest-approved cancellation behavior from Fix 1 already passed.

### Implementation and after results

Approval, rejection, return, and cancellation now run in transactions and lock the borrow row with `lockForUpdate()`. Approval and return also lock the book row. Transitions are restricted to `Applied -> Approved`, `Applied -> Rejected`, and `Approved -> Returned`. Approval validates a non-negative integer stock value greater than zero, then performs an atomic conditional decrement; return validates the inventory value and performs an atomic conditional increment. The borrow status is saved in the same transaction, so an aborted write rolls back both records. Missing borrow/book records use `findOrFail()`; invalid transitions, unavailable stock, invalid quantities, or a stale quantity update return `409`.

The focused inventory-transition tests passed after implementation:

| Result | Count / measurement |
|---|---:|
| Total tests | 11 |
| Passed | 11 |
| Failed | 0 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 56 |
| Execution time | 4.608 seconds |
| Peak memory | 54.00 MB |

The combined Fix 1 and Fix 2 regression tests also passed: **18 tests, 77 assertions, 0 failures, 0 skipped, 0 errors; 5.187 seconds; 54.00 MB peak memory**. Cases cover the allowed transitions, rejected transitions, out-of-stock approval, two requests competing for the last copy, repeated approval/return, missing IDs, and both sequential orderings of cancellation versus approval.

### Database audit recheck and changed files

- `AdminController.php:255-324` uses transactions and borrow-row locks for all three state transitions; approval/return lock the related book and use conditional query-builder decrement/increment operations.
- `HomeController.php:80-91` locks and deletes only an owner-scoped `Applied` request inside a transaction. Approval and cancellation therefore serialize on the same borrow row on databases that implement `SELECT ... FOR UPDATE`: if cancellation wins, approval finds no row; if approval wins, cancellation no longer matches `Applied`.
- Static review and feature tests confirm each state transition updates status/stock as intended, repeated transitions do not repeat arithmetic, and missing records return 404. PHP syntax checks passed for both changed controllers and the new test file.
- Changed for Fix 2: `app/Http/Controllers/AdminController.php`, `app/Http/Controllers/HomeController.php`, `tests/Feature/BorrowInventoryTransitionTest.php`, and this `docs/IMPROVEMENTS.md`. Fix 1's route, form, tests, and previous reports remain intact. No migration, dependency, or PHPUnit configuration was changed.

### Remaining limitations

- These tests ran on SQLite `:memory:`. SQLite may ignore `lockForUpdate()`; the suite tests sequential state outcomes and atomic updates, **not** concurrent MySQL locking or transaction behavior. No MySQL database was contacted. Verify concurrent behavior separately in an explicitly authorized disposable MySQL test database before relying on engine-specific behavior.
- `books.quantity` remains a nullable string in the existing migration. The transition paths reject non-integer/negative inventory values before arithmetic, but this fix does not add a database-level numeric type or check constraint for writes outside these paths.
- The administrator approval/rejection/return routes remain GET routes; that separate state-changing-GET/CSRF finding was not changed as part of Fix 2.
- The full PHPUnit suite was not rerun. The earlier 32-test baseline and Fix 1 results are preserved.

## Changes made

- Updated `phpunit.xml` with forced in-memory SQLite settings and an isolated config-cache path.
- Updated this setup record with PHP 8.4, Composer, effective Laravel config, in-memory connection verification, and the actual PHPUnit baseline.
- Added before/after evidence for Fix 1 and its focused security regression tests.
- Added before/after evidence, database audit checks, and concurrency limitations for Fix 2.
- Previous audit and validation reports were preserved.

## Fix 3 — State-changing routes and CSRF-protected forms

The database-isolation preflight was run immediately before both the pre-fix and post-fix test commands using `C:\php84\php.exe`. Each check reported PHP **8.4.27**, effective SQLite `:memory:`, empty configured connection URLs, no connection targeting `library_system`, and no test-specific config-cache file. A harmless PDO SQLite `SELECT 1` passed, and `PRAGMA database_list` confirmed the in-memory database had no backing file. Tests ran only after those checks passed.

### Before implementation

Added `StateChangingRoutesTest` and changed the existing borrow-transition regression tests to request the intended PATCH method. Ran the focused regression set against the old routes:

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml --filter "StateChangingRoutesTest|BorrowInventoryTransitionTest|BorrowRequestCancellationTest"`

| Result | Count / measurement |
|---|---:|
| Total tests | 28 |
| Passed | 7 |
| Failed | 21 |
| Assertions | 44 |
| Peak memory | 54.00 MB |

The seven existing Fix 1 tests passed. Each of the seven state-changing GET regression cases demonstrated mutation before failing: category, book, and user rows were deleted; approval, return, and rejection changed status/inventory; and an authenticated GET created a borrow request. The updated Fix 2 PATCH cases and new POST/DELETE cases received HTTP 405 because those methods were not registered on the original routes. No tests were skipped or errored.

### Implementation and after results

Changed the administrator mutations to DELETE for category/book/user deletion and PATCH for approval, return, and rejection. Borrow requests now use authenticated POST. Updated every affected control in the admin and catalog Blade views to submit forms with `@csrf` and the matching `@method('DELETE')` or `@method('PATCH')` override where needed. Existing delete confirmation dialogs now submit their forms instead of navigating to a GET URL. Button styling and labels were retained.

Rechecked isolation and reran the focused set, including the new route/UI regressions and both previous fix suites:

| Result | Count / measurement |
|---|---:|
| Total tests | 31 |
| Passed | 31 |
| Failed | 0 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 136 |
| Execution time | 8.152 seconds |
| Peak memory | 54.00 MB |

The new tests verify GET requests return 405 without changing database state for all seven endpoints; authenticated POST creates a request while guest POST redirects to login; administrator DELETE actions work; a non-administrator is forbidden from deleting an admin resource; and the relevant rendered forms contain CSRF fields and method overrides. The existing Fix 1 cancellation and Fix 2 transition regressions passed unchanged in the combined run.

### Security recheck and changed files

- `routes/web.php` registers `DELETE cat_delete/{id}`, `DELETE book_delete/{id}`, `PATCH approved_book/{id}`, `PATCH returned_book/{id}`, `PATCH rejected_book/{id}`, `DELETE delete_user/{id}`, and authenticated `POST borrow_books/{id}`. `route:list` confirmed those effective methods and middleware. The six admin endpoints remain behind the existing `auth` and `admin` middleware group; borrowing now has `auth`.
- Static search found no remaining affected action links using `href` and no GET route definitions for these endpoints. Feature tests confirm the seven old GET requests do not mutate records.
- `RouteServiceProvider` assigns `web` middleware to `routes/web.php`. `Kernel.php` includes the application's `VerifyCsrfToken` middleware in the web group; its exception list is empty. The admin and catalog views render form tokens and the expected method overrides.
- Laravel disables CSRF token enforcement during ordinary feature tests. These tests verify the web middleware configuration and rendered form fields, **not** rejection of invalid/missing tokens at runtime. No claim is made that the feature tests prove CSRF enforcement.
- Fix 3 changed `routes/web.php`; `resources/views/admin/category.blade.php`, `show_book.blade.php`, `borrow_request.blade.php`, and `show_user.blade.php`; `resources/views/home/book.blade.php`, `book_details.blade.php`, and `explore.blade.php`; and the tests `StateChangingRoutesTest.php` plus the HTTP methods in `BorrowInventoryTransitionTest.php`. This section was added to `docs/IMPROVEMENTS.md`. No application controller, database, migration, dependency, or configuration was changed for Fix 3.
- PHP syntax checks for the changed route and test files passed, and `git diff --check` passed. The Git baseline remains `202564689c7d7ded99a69fde06d754629ff753cd`.

### Remaining limitations

- SQLite `:memory:` feature tests validate sequential route and state behavior, not MySQL locking or concurrent request behavior.
- No request was used to test a deliberately invalid CSRF token because Laravel's test environment bypasses token validation. A separate authorized runtime verification would be required to observe an actual CSRF rejection.
- The full PHPUnit suite was not rerun. The original 32-test baseline and all prior fix results remain recorded above.

## Fix 4 — Eager-load rendered relationships

Before each Fix 4 test run, the isolated database preflight passed using `C:\php84\php.exe` (PHP 8.4.27): effective SQLite `:memory:`, empty configured connection URLs, no configured connection targeting `library_system`, and no test-specific config cache. A harmless in-memory SQLite `SELECT 1` passed, and `PRAGMA database_list` confirmed that the database has no backing file. The original MySQL database was not contacted.

### Measurement scope and fixtures

`RelationshipEagerLoadingTest` seeds three books, each in a distinct category, and three borrow records with distinct books. It starts `DB::listen()` only after fixture setup and measures SELECT statements referencing the relevant base/relationship tables during each page request:

- Admin book list: `books` and `categories`.
- Admin borrow requests: `borrows`, `users`, and `books`.
- User borrow history: `borrows` and `books`.

Displayed titles, categories, and owner names are asserted in the same tests. This is a query-count measurement for those page requests at a fixed fixture size of three; it is not a response-time or MySQL benchmark.

### Before implementation

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml --filter RelationshipEagerLoadingTest`

| Page | Measured related SELECTs | Breakdown |
|---|---:|---|
| Admin book list | 4 | 1 books query + 3 category queries |
| Admin borrow requests | 7 | 1 borrows query + 3 user queries + 3 book queries |
| User borrow history | 4 | 1 borrows query + 3 book queries |
| **Total** | **15** | |

The three tests failed at the expected query-count assertions (3 tests, 0 passed, 3 failed, 19 assertions; 0.826 seconds; 48.00 MB peak memory). Their page-rendering and displayed-data assertions passed before the query-count failures, confirming the existing output while identifying the repeated relationship reads.

### Implementation and after results

Applied Eloquent eager loading only to the relationships accessed by these views:

- `AdminController::show_book()` now uses `Book::with('category')->get()`.
- `AdminController::borrow_request()` now uses `Borrow::with(['user', 'book'])->get()`.
- `HomeController::book_history()` now uses `Borrow::with('book')` before applying the existing owner filter.

The same tests and fixture cardinalities then measured:

| Page | Before | After | Reduction |
|---|---:|---:|---:|
| Admin book list | 4 | 2 | 50.00% |
| Admin borrow requests | 7 | 3 | 57.14% |
| User borrow history | 4 | 2 | 50.00% |
| **Total** | **15** | **7** | **53.33%** |

The percentage is `(15 - 7) / 15 * 100 = 53.33%` for the scoped SELECT statements. The post-fix values are asserted by the passing query-listener tests.

After rechecking isolation, ran the new regression tests together with the prior Fix 1, Fix 2, and Fix 3 tests:

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml --filter "RelationshipEagerLoadingTest|BorrowRequestCancellationTest|BorrowInventoryTransitionTest|StateChangingRoutesTest"`

| Result | Count / measurement |
|---|---:|
| Total tests | 34 |
| Passed | 34 |
| Failed | 0 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 155 |
| Execution time | 7.961 seconds |
| Peak memory | 54.00 MB |

### Database/performance recheck and changed files

- The three measured query paths now issue a fixed set of SELECTs for the seeded rows rather than one lazy relationship SELECT per row. The view relationships remain `category`, `user`, and `book`, matching the existing Eloquent relationship methods on `Book` and `Borrow`.
- PHP syntax checks passed for `AdminController.php`, `HomeController.php`, and the new test file; `git diff --check` passed.
- Fix 4 changed `app/Http/Controllers/AdminController.php`, `app/Http/Controllers/HomeController.php`, and added `tests/Feature/RelationshipEagerLoadingTest.php`. This section was appended to `docs/IMPROVEMENTS.md`. Previous reports and test baselines were preserved.
- No migration, index, dependency, application configuration, database record, or pagination change was made. Pagination remains for Fix 5.

### Limitations

- These query counts were collected using SQLite `:memory:` and three seeded records per relationship path. They demonstrate the ORM query pattern and reduction in related SELECT count; they do not establish MySQL query latency, throughput, or production performance.
- No endpoint latency, load, or concurrency test was performed. PHPUnit suite duration is test-run duration, not a page response-time measurement.
- The full PHPUnit suite was not rerun; the combined focused suites for Fixes 1–4 passed. The original 32-test baseline remains preserved above.

## Fix 5 — Dashboard counts and paginated listings

**Git baseline:** `202564689c7d7ded99a69fde06d754629ff753cd`

Before each Fix 5 test run, the isolation preflight used `C:\php84\php.exe` (PHP 8.4.27) to bootstrap Laravel and verify that the effective connection was SQLite `:memory:`, all configured connection URLs were empty, no configured database target was `library_system`, and the test-specific config-cache file was absent. A harmless in-memory PDO `SELECT 1` passed, and `PRAGMA database_list` confirmed that the main database had no backing file. Tests ran only after this check passed; the original MySQL database was not contacted.

### Measurement setup and pre-change behavior

`Fix5PaginationTest` seeds 20 categories, 20 searchable books plus one in another category, 20 users, and 20 borrow records. The same test fixtures and request scope were used for before/after measurements. It records SELECT counts, Eloquent models hydrated, elapsed in-process request time, and the per-request PHP peak-memory increase. Pagination measurements use page 2 where indicated. The measured pre-change values are listed below. A separate pre-change PHPUnit pass/fail summary is not available in the retained run record, so no baseline test counts are asserted here.

### Implementation and before/after measurements

Dashboard totals now use `User::count()` and `Book::count()` instead of hydrating full collections. The admin category, book, borrow-request, and user listings, and the public catalog, search/category results, and borrow history now use pagination. Search input and query parameters are retained in pagination links. Eager loading from Fix 4 remains in place. Complete category collections remain for dropdowns and `Book::all()` remains in the QR PDF export, where the full set is intentionally needed.

The table gives actual per-request model hydration and SELECT counts. SELECT totals include pagination's `COUNT(*)` queries; therefore listing query totals increase even while the number of models hydrated decreases.

| Page / request | Before: models hydrated / SELECTs | After: models hydrated / SELECTs |
|---|---|---|
| Admin dashboard | 22 users + 21 books / 4 | 0 users + 0 books / 4 |
| Admin categories | 20 categories / 1 | 15 categories / 2 |
| Admin books | 21 books + 2 categories / 2 | 12 books + 1 category / 3 |
| Admin borrow requests | 20 borrows + 1 user + 20 books / 3 | 15 borrows + 1 user + 15 books / 4 |
| Admin user search, page 1 | 20 users / 1 | 15 users / 2 |
| Admin user search, page 2 | 20 users / 1 | 5 users / 2 |
| Home index | 21 books + 20 categories / 2 | 12 books + 12 categories / 4 |
| Explore, books page 2 | 21 books + 20 categories / 2 | 9 books + 8 categories / 4 |
| Search, books page 2 | 20 books + 20 categories / 2 | 8 books + 12 categories / 4 |
| Category search, books page 2 | 20 books + 20 categories / 2 | 8 books + 12 categories / 4 |
| Borrow history, page 1 | 20 borrows + 20 books / 2 | 10 borrows + 10 books / 3 |
| Borrow history, page 2 | 20 borrows + 20 books / 2 | 10 borrows + 10 books / 3 |

Measured elapsed in-process request time and peak-memory increase are included for transparency, not as benchmark claims. Values are one observation per request, in milliseconds and bytes respectively:

| Page / request | Time before -> after (ms) | Peak-memory increase before -> after (bytes) |
|---|---:|---:|
| Admin dashboard | 37.903 -> 40.668 | 1,609,224 -> 1,518,128 |
| Admin categories | 4.890 -> 238.851 | 184,976 -> 521,808 |
| Admin books | 214.691 -> 249.327 | 1,417,224 -> 1,386,240 |
| Admin borrow requests | 5.627 -> 67.137 | 244,448 -> 227,808 |
| Admin user search, page 1 | 5.205 -> 77.891 | 188,760 -> 187,880 |
| Admin user search, page 2 | 3.820 -> 6.751 | 182,104 -> 148,456 |
| Home index | 7.420 -> 180.399 | 258,384 -> 339,584 |
| Explore, books page 2 | 4.830 -> 90.904 | 234,216 -> 336,984 |
| Search, books page 2 | 4.252 -> 6.923 | 198,368 -> 194,200 |
| Category search, books page 2 | 4.254 -> 6.731 | 199,408 -> 194,856 |
| Borrow history, page 1 | 5.117 -> 74.675 | 235,880 -> 226,560 |
| Borrow history, page 2 | 4.253 -> 7.124 | 210,536 -> 185,792 |

The first category/home requests include view compilation and other variable test-process costs; timings are not warmed, repeated, or statistically summarized. They do not establish a stable latency improvement, and SQLite request times do not represent MySQL performance. Peak-memory values are PHP test-process measurements, not operating-system resident memory.

The preserved full-collection exceptions were also checked: category dropdowns still expose the complete seeded category collection, and the QR PDF export still loads all 21 books with one SELECT. Its observed time was 2,515.408 ms before and 602.639 ms after, with peak-memory increase 11,210,552 and 11,205,824 bytes respectively. This is a single QR-rendering observation with high runtime variability; no performance improvement is claimed for it.

### Regression results and code recheck

After implementation, `Fix5PaginationTest` passed: **5 tests, 85 assertions, 0 failures, 0 skipped, 0 errors; 2.612 seconds; 60 MB peak memory**. It verifies database-level dashboard counts, bounded page records, retained search/category filters, eager-loaded display data, complete dropdown/export collections, and the recorded query/model/time/memory measurements.

The combined regression set for Fixes 1–5 then passed after updating Fix 4 query-count expectations to include the new paginator count query and adapting the Fix 3 direct-view test fixture to supply a paginator:

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml --filter "Fix5PaginationTest|RelationshipEagerLoadingTest|BorrowRequestCancellationTest|BorrowInventoryTransitionTest|StateChangingRoutesTest"`

| Result | Count / measurement |
|---|---:|
| Total tests | 39 |
| Passed | 39 |
| Failed | 0 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 240 |
| Execution time | 9.084 seconds |
| Peak memory | 62.00 MB |

The combined run was preceded by the successful SQLite isolation preflight. PHP syntax checks passed for both changed controllers and the three relevant feature-test files. `git diff --check` passed. Static search confirms the remaining `Category::all()` calls are used for complete dropdown options and `Book::all()` is used by the complete QR PDF export; other inspected catalog/listing actions use pagination. The views render the pagination controls and the regression suite verifies their requests, filters, and displayed data.

### Files changed for Fix 5

- Controllers: `app/Http/Controllers/AdminController.php`, `app/Http/Controllers/HomeController.php`.
- Pagination UI: `resources/views/admin/category.blade.php`, `resources/views/admin/show_book.blade.php`, `resources/views/admin/borrow_request.blade.php`, `resources/views/admin/show_user.blade.php`, `resources/views/home/category.blade.php`, `resources/views/home/book.blade.php`, `resources/views/home/explore.blade.php`, and `resources/views/home/book_history.blade.php`.
- Regression and measurement tests: `tests/Feature/Fix5PaginationTest.php`; `tests/Feature/RelationshipEagerLoadingTest.php` (accounts for pagination count queries while retaining eager-loading assertions); `tests/Feature/StateChangingRoutesTest.php` (uses the paginator expected by the updated book-list view).
- Recorded this implementation and actual measurements in `docs/IMPROVEMENTS.md`.

No application database, migrations, dependencies, tests outside the focused regression fixtures, or unrelated features were changed. No load or external testing was performed. The entire PHPUnit suite was not rerun. Query-count increases from pagination totals are expected; do not interpret them as a query reduction. SQLite tests verify returned records and ORM query patterns, not MySQL performance or concurrency.

## Fix 6 — Server-side category validation

**Git baseline:** `202564689c7d7ded99a69fde06d754629ff753cd`

### Isolation and pre-fix regression evidence

All PHP commands used `C:\php84\php.exe` (PHP 8.4.27). Before each PHPUnit run, Laravel was bootstrapped with the forced test settings and the effective connection was confirmed as SQLite `:memory:`. Configured connection URLs were empty, no connection targeted `library_system`, the test-specific config-cache file was absent, a harmless PDO SQLite `SELECT 1` succeeded, and `PRAGMA database_list` showed no backing file. The original MySQL database was not contacted.

Added focused tests for valid 255-character create/update names and for empty, missing, non-string, and 256-character values on both operations. The test class was first run before changing the implementation:

| Result | Count / measurement |
|---|---:|
| Total tests | 10 |
| Passed | 2 |
| Failed | 8 |
| Assertions | 18 |
| Execution time | 2.744 seconds |
| Peak memory | 52.00 MB |

Both valid cases passed. All eight invalid-input cases failed to receive the required validation behavior: several malformed submissions returned HTTP 500, while the others proceeded without a validation error. The original handlers assigned request values directly to `cat_title`, with no required, type, or length validation.

### Implementation and verification

`AdminController::add_category()` now validates `category` as `required|string|max:255` and persists only `$validated['category']`. `AdminController::update_category()` applies the same rules to `cat_name` and persists only `$validated['cat_name']`. Validation failures return to the originating form with field-specific errors before a category is created or updated.

The add and edit forms now render their respective validation messages, apply the invalid style, and retain the prior user input (`old()`), falling back to the existing category name in the edit form. Error text is output through escaped Blade interpolation.

The focused Fix 6 suite passed:

| Result | Count / measurement |
|---|---:|
| Total tests | 12 |
| Passed | 12 |
| Failed | 0 |
| Assertions | 55 |
| Execution time | 1.315 seconds |
| Peak memory | 50.00 MB |

The tests confirm valid boundary-length values are persisted; empty, missing, array/non-string, and oversized inputs produce field validation errors; rejected creates leave the table empty; rejected updates preserve the existing record and row count; and both forms display validation messages.

The new tests and previous Fix 1–5 regression suites then passed together:

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml --filter "Fix6CategoryValidationTest|Fix5PaginationTest|RelationshipEagerLoadingTest|BorrowRequestCancellationTest|BorrowInventoryTransitionTest|StateChangingRoutesTest"`

| Result | Count / measurement |
|---|---:|
| Total tests | 51 |
| Passed | 51 |
| Failed | 0 |
| Skipped | 0 |
| Errored | 0 |
| Assertions | 295 |
| Execution time | 9.897 seconds |
| Peak memory | 64.00 MB |

The combined run was preceded by the same successful isolation preflight. PHP syntax checks passed for `AdminController.php` and `Fix6CategoryValidationTest.php`; `git diff --check` passed.

### Code-review and QA checks

- Both category write handlers enforce the requested non-empty string and 255-character maximum before constructing/saving a new category or assigning the update value.
- Static search found no remaining direct assignments from `$request->category` or `$request->cat_name` to `cat_title`.
- Validation fields match their respective forms; the add and edit views render errors and preserve submitted values.
- Category routes remain within the existing authenticated administrator middleware group. No route, authorization rule, database schema, dependency, or unrelated code changed.
- The prior validation/audit reports and Fix 1–5 implementation records remain intact. The full PHPUnit suite was not run; verification covers the focused regression suites listed above.

### Files changed for Fix 6

- `app/Http/Controllers/AdminController.php`
- `resources/views/admin/category.blade.php`
- `resources/views/admin/edit_category.blade.php`
- `tests/Feature/Fix6CategoryValidationTest.php`
- This `docs/IMPROVEMENTS.md` section

## Final verification — Assignment 4, Task 5

**Verification date:** 2026-12-06
**Git baseline:** `202564689c7d7ded99a69fde06d754629ff753cd`

### Test environment and complete PHPUnit result

All PHP commands used `C:\php84\php.exe` (**PHP 8.4.27**). Immediately before the complete test run, Laravel's effective default connection was verified as SQLite `:memory:`; configured connection URLs were empty; no configured connection targeted `library_system`; and the isolated config-cache file was absent. A harmless PDO SQLite `SELECT 1` passed, and `PRAGMA database_list` confirmed the in-memory database had no backing file. PHPUnit migrations and test data were therefore confined to the in-memory test database; the original MySQL database was not contacted.

**Command:** `C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml`

| Result | Original baseline | Final run |
|---|---:|---:|
| Total tests | 32 | 83 |
| Passed | 22 | 73 |
| Failed | 3 | 3 |
| Skipped | 7 | 7 |
| Errored | 0 | 0 |
| Assertions | 44 | 339 |
| Execution time | 28.207 seconds | 13.562 seconds |
| Peak memory | 56.00 MB | 66.00 MB |

The three failures are the same tests that failed in the original baseline:

1. `AuthenticationTest::test_users_can_authenticate_using_the_login_screen` expects `/dashboard`; the configured successful-login destination is `/home`.
2. `ExampleTest::test_the_application_returns_a_successful_response` receives HTTP 500 because its request queries books without the test requesting a refreshed/migrated database.
3. `RegistrationTest::test_new_users_can_register` is not authenticated after registration; the test payload omits `phone` and `address`, which the registration action indexes.

No new failures or errors appeared. The suite grew by 51 tests and 295 assertions while the same three baseline failures and seven skips remain. The timing and memory values are test-process totals for suites of different sizes and composition; they are not comparable application performance measurements.

### Verification of the six planned fixes

| Fix | Final source and regression evidence | Status / limits |
|---|---|---|
| 1. Borrow-request cancellation | `routes/web.php:74` exposes authenticated DELETE only. `HomeController.php:83-91` limits deletion to the signed-in owner and `Applied` status and returns 404 for ineligible/missing rows. History uses a CSRF DELETE form. `BorrowRequestCancellationTest` passes. | Effective in source and sequential SQLite feature tests. |
| 2. Borrow/inventory consistency | `AdminController.php:267-342` wraps transitions in transactions, locks borrow/book rows, enforces `Applied -> Approved/Rejected` and `Approved -> Returned`, rejects unavailable/invalid stock, and uses conditional inventory updates. `BorrowInventoryTransitionTest` passes. | Effective in source and sequential SQLite tests. SQLite does not prove MySQL row-locking or concurrent behavior. |
| 3. State-changing routes / CSRF | Admin deletion uses DELETE; approval/return/rejection use PATCH; borrowing uses authenticated POST; cancellation uses authenticated DELETE (`routes/web.php:38,46,52-54,60,71,74`). The web middleware includes CSRF verification and relevant forms include `@csrf` and method overrides. `StateChangingRoutesTest` passes. | No state-changing GET remains for these endpoints. Standard Laravel feature tests bypass CSRF token enforcement, so invalid-token rejection was not claimed or tested. |
| 4. N+1 queries | `AdminController.php:168-170,258-260` eager-loads book categories and borrow user/book relations; `HomeController.php:70-73` eager-loads borrow-history books. `RelationshipEagerLoadingTest` passes. | Query-count evidence remains in the Fix 4/Fix 5 sections. Current paginated counts include the paginator aggregate query (3/4/3 for the three-row book/borrow/history fixtures); these are not the earlier non-paginated 2/3/2 totals. |
| 5. Pagination and dashboard counts | Dashboard uses `User::count()`/`Book::count()` (`AdminController.php:29-30`). Admin and public listing methods paginate and retain query strings; intentional full category dropdowns and complete QR PDF collection remain. `Fix5PaginationTest` passes. | The measured seeded before/after record, query, timing, and memory observations and their limitations are preserved above. No new benchmark or MySQL measurement was made. |
| 6. Category validation | Creation/update require `required|string|max:255` and persist validated values (`AdminController.php:68-79,101-113`). Both category forms display validation messages. `Fix6CategoryValidationTest` passes for valid 255-character, empty, missing, non-string, and oversized inputs and verifies rejected writes do not alter records. | Effective in source and the isolated SQLite tests. |

The combined Fix 1–6 regression selection also passed immediately before the full suite: **51 tests, 295 assertions, 0 failures, 0 skips, 0 errors; 9.897 seconds; 64.00 MB**. The final complete-suite run above is the final test result.

### Final read-only audit results

The installed Laravel Security Audit, Performance Engineer, Database Optimizer, Code Reviewer, and Test Automator skills were used to review the current source and prior reports. No skill scripts, network/package-registry audits, external services, load tests, migrations, or production database operations were run. Existing reports `SECURITY_REPORT.md`, `PERFORMANCE_REPORT.md`, `DATABASE_REPORT.md`, `CODE_REVIEW_REPORT.md`, `TESTING_REPORT.md`, and `VALIDATION_REPORT.md` were preserved; only this improvements log was extended.

**Resolved issues:** The six Task 5 fixes above are present and their regression tests pass. The former unbounded collection/dashboard hydration issue, measured list N+1 patterns, category validation gap, unauthenticated cancellation, non-atomic borrow transitions, and specified state-changing GET routes are addressed.

**Remaining findings and limitations:**

| Area | Remaining finding | Confidence / verification limit |
|---|---|---|
| Security / uploads | Book and author image files retain the client-provided original filename and are moved into public directories (`AdminController.php:148-158,234-248`). Image/MIME checks exist, but PHP execution behavior depends on deployment configuration. | **Unverified**, medium severity (high impact only if the deployed server executes PHP in these directories); no web-server configuration or live upload behavior was tested. |
| Dependencies | The saved npm snapshot records 11 advisories (8 high, 3 moderate) in development dependencies. The Composer snapshot includes a critical Laravel TokenGuard advisory affecting locked `laravel/framework` `v10.49.1` (below the cited fixed version `10.50.4`), a high Guzzle advisory for locked `guzzlehttp/guzzle` `7.10.0`, and medium/low Dompdf advisories for `dompdf/dompdf` `v3.1.4`. | Snapshot evidence is present; current advisory status and runtime reachability are **unverified**. No fresh network/package audit or application reachability analysis was performed. |
| Performance | QR images are still generated during each admin book-list request and per book in the complete QR PDF; the bulk export intentionally loads all books. Search still uses leading-wildcard `LIKE` on title/author. | Code patterns confirmed; production latency, memory pressure, and query-plan impact are unmeasured. Fix 5's one-run seeded measurements remain documented above and are not generalized. |
| Database | Borrow migration still uses `onDeleted('cascade')`; `books.quantity` remains a nullable string and borrow status remains an unconstrained string. Index presence in a deployed database is not known. | Migration definitions confirmed; applied schema/index state was not inspected. |
| Database / concurrency | Borrow-request creation still performs the active-request check and insertion separately (`HomeController.php:47-60`), so duplicate requests under concurrent submission remain possible absent a database invariant. | Plausible source-level race, not concurrency-tested. Fix 2 locking/transactions were tested only with SQLite; MySQL behavior is unverified. |
| Code review | Registration still validates neither `phone` nor `address` before persisting them (`app/Actions/Fortify/CreateNewUser.php:22-33`). Several admin handlers still dereference nullable `find()` results. | Source findings; the registration mismatch is corroborated by the unchanged baseline test failure. |
| QA | Seven tests remain skipped and three baseline tests remain failing as described above. No dedicated upload-format tests, runtime invalid-CSRF-token test, or MySQL concurrency test was performed. | Exact suite counts are measured; those additional runtime behaviors remain unverified. |

Performance timing and memory values in this document are scoped in-process test measurements, not production benchmarks. Full-suite timing is not a request latency metric. SQLite validates the implemented sequential logic but cannot establish MySQL locking/concurrency behavior. No application code, tests, dependencies, configuration, migrations, or database records were changed for this final verification.

The security review found no confirmed SQL injection, application-data XSS, mass-assignment, or sensitive-response exposure in the inspected source. The CSRF middleware is enabled for web routes and no relevant exclusions were found; feature tests do not establish rejection of invalid CSRF tokens.
