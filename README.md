# Assignment 4 — AI-Powered Laravel Project Auditing

| Course detail | Value |
|---|---|
| Student | Haneen Majdi Salem Al-Wadia |
| Student ID | 220221284 |
| Course | Web Development 3 |
| Instructor | Mohammad Al-Agha |

## Project overview and attribution

This assignment audits and improves an existing Laravel library management application. The original project is maintained at [pangeran-droid/library-management-system](https://github.com/pangeran-droid/library-management-system). This submission preserves the original project attribution and license; it does not claim authorship of the upstream application.

The application supports book and category management, user accounts and roles, book borrowing and returns, catalog search, an administrator dashboard, and QR-code/PDF functionality. Assignment 4 documents read-only audits and six focused fixes covering borrow-request cancellation, inventory/state consistency, state-changing routes, N+1 queries, pagination/counts, and category validation.

## Technologies and system requirements

| Technology | Project requirement / use |
|---|---|
| PHP | `^8.1` per `composer.json`; final verification used PHP 8.4.27 |
| Laravel | 10.x |
| Jetstream / Livewire | Jetstream 4.x, Livewire 3.x |
| Frontend | Vite, Tailwind CSS, Bootstrap-based application views |
| Database | MySQL/MariaDB for local application use; SQLite `:memory:` for tests |
| Other packages | DomPDF, Endroid QR Code, Laravel Sanctum |
| Build tools | Composer, Node.js, npm |

PHP needs the extensions required by the installed Composer packages and the selected database driver. This environment verified PDO, `pdo_mysql`, `pdo_sqlite`, SQLite, OpenSSL, mbstring, tokenizer, XML/DOM, fileinfo, and ctype. GD may be needed for image/QR rendering features, depending on the selected QR writer.

## Local installation and configuration

1. Install PHP 8.1 or later, Composer, Node.js/npm, Git, and a local MySQL/MariaDB server. Make sure the required PHP extensions are enabled.
2. Clone the original repository and install dependencies:

   ```powershell
   git clone https://github.com/pangeran-droid/library-management-system.git
   Set-Location library-management-system
   composer install
   npm ci
   ```

3. Create a local environment file:

   ```powershell
   Copy-Item .env.example .env
   ```

   On Bash, use `cp .env.example .env`. Generate an application key:

   ```powershell
   php artisan key:generate
   ```

4. Create a **local development** database, for example `library_system`, then update the database values in `.env` with credentials for your local database:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=library_system
   DB_USERNAME=your_local_user
   DB_PASSWORD=your_local_password
   ```

   Replace the example values with your own local configuration. Do not commit `.env` or use production credentials in a development environment. Set `APP_DEBUG=false` outside local development.

5. Apply migrations and, if appropriate for a disposable local database, seed sample data:

   ```powershell
   php artisan migrate --seed
   ```

   Review `database/seeders/DatabaseSeeder.php` before seeding: it creates demo accounts using hard-coded credentials. Do not use those accounts or the seeder as production credentials/data.

6. Build frontend assets and start the application:

   ```powershell
   npm run build
   php artisan serve
   ```

   For frontend development with Vite, run `npm run dev` in a separate terminal. The development server is normally available at `http://127.0.0.1:8000`.

## Assignment 4 fixes and measured results

| Fix | Summary |
|---|---|
| 1. Borrow-request cancellation | Requires authentication, checks request ownership and `Applied` status, uses a DELETE route, and handles unavailable records safely. |
| 2. Borrow/inventory consistency | Uses transactions and row locks, validates allowed status transitions and stock, and prevents repeat inventory changes. |
| 3. State-changing routes | Replaces the specified state-changing GET routes with POST, PATCH, or DELETE and updates forms with CSRF fields and method overrides. |
| 4. N+1 queries | Eager-loads category, user, and book relationships used by admin lists and borrow history. |
| 5. Pagination and counts | Uses database counts for dashboard totals and paginates the relevant book, category, borrow, history, and user listings while retaining filters. |
| 6. Category validation | Validates category creation and updates as required strings of no more than 255 characters, persists only validated values, and displays form errors. |

### Regression-test results

The original PHPUnit baseline had 32 tests: 22 passed, 3 failed, 7 skipped, and 0 errored (44 assertions; 28.207 seconds; 56 MB peak memory). The final complete suite had 83 tests: 73 passed, **3 failed**, **7 skipped**, and 0 errored (339 assertions; 13.562 seconds; 66 MB peak memory).

**All 51 new regression tests passed** together (295 assertions; 9.897 seconds; 64 MB peak memory). These cover the six fixes. The full suite's three failures are the same baseline failures: a login redirect expectation mismatch, the starter homepage test querying an unmigrated in-memory database, and a registration test omitting `phone` and `address`. The same seven tests remain skipped. See [IMPROVEMENTS.md](docs/IMPROVEMENTS.md) for failure details and the exact commands.

### Measured improvements

- In the three-row relationship-query fixture, the pre-eager-loading counts were 4 SELECTs for the admin book list, 7 for borrow requests, and 4 for borrow history (15 total). Eager loading alone reduced these to 2/3/2 (7 total). After pagination, the current counts are 3/4/3 (10 total), including one paginator count query per page. These are SQLite test measurements, not MySQL benchmarks.
- Dashboard count queries no longer hydrate the 22 seeded users and 21 books solely to count them; the measured User/Book model hydration for the dashboard fell from 43 models to zero, with the same four total SELECTs in that measurement.
- Pagination bounded measured examples: the admin user search page 2 loaded 5 users instead of 20; the home index loaded 12 books and 12 categories instead of 21 books and 20 categories. Other before/after record, query, timing, and memory observations are recorded in [IMPROVEMENTS.md](docs/IMPROVEMENTS.md).
- Response-time and memory figures are single in-process test observations and varied across runs; no stable latency improvement is claimed. The complete QR PDF intentionally still loads all books. SQLite measurements do not establish production or MySQL performance.

## Running tests safely

`phpunit.xml` forces `APP_ENV=testing`, SQLite `:memory:`, an empty `DATABASE_URL`, SQLite foreign-key enforcement, and a separate Laravel config-cache path. Run PHPUnit **with this configuration**:

```powershell
C:\php84\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.xml
```

If PHP is installed elsewhere, substitute that PHP executable. Do not use PHPUnit's `--no-configuration` option or override the forced database settings. Before running tests, verify the effective connection is SQLite `:memory:` and does not resolve to `library_system`; abort if isolation cannot be confirmed. Migrations and test data then exist only in the disposable in-memory database and disappear when the test process ends.

## Installed AI audit skills

The following existing skills were installed and used for the Assignment 4 audits:

| Skill | Original source |
|---|---|
| Laravel Security Audit | [sickn33/agentic-awesome-skills — laravel-security-audit](https://github.com/sickn33/agentic-awesome-skills/tree/main/plugins/agentic-awesome-skills-claude/skills/laravel-security-audit) |
| Performance Engineer | [sickn33/agentic-awesome-skills — performance-engineer](https://github.com/sickn33/agentic-awesome-skills/tree/main/skills/performance-engineer) |
| Database Optimizer | [sickn33/agentic-awesome-skills — database-optimizer](https://github.com/sickn33/agentic-awesome-skills/tree/main/skills/database-optimizer) |
| Code Reviewer | [sickn33/agentic-awesome-skills — code-reviewer](https://github.com/sickn33/agentic-awesome-skills/tree/main/skills/code-reviewer) |
| Test Automator | [sickn33/agentic-awesome-skills — test-automator](https://github.com/sickn33/agentic-awesome-skills/tree/main/skills/test-automator) |

## Audit and improvement reports

- [Security audit](docs/SECURITY_REPORT.md)
- [Performance audit](docs/PERFORMANCE_REPORT.md)
- [Database audit](docs/DATABASE_REPORT.md)
- [Code review and architecture audit](docs/CODE_REVIEW_REPORT.md)
- [Testing and QA audit](docs/TESTING_REPORT.md)
- [Validation and critical-thinking report](docs/VALIDATION_REPORT.md)
- [Test environment, baselines, fixes, and final verification](docs/IMPROVEMENTS.md)

## Remaining issues and verification limitations

- The complete PHPUnit suite retains three baseline failures and seven skipped tests, as detailed above.
- The saved dependency audit snapshots report advisories, including a critical Laravel TokenGuard advisory and high npm/Guzzle advisories. These snapshots were not refreshed against external registries, and application reachability was not established.
- Public image uploads retain client-provided filenames. Whether uploaded content can execute depends on deployment web-server configuration, which was not tested.
- QR generation remains repeated for book lists/details and the full PDF export; leading-wildcard book search may scan more rows as the catalog grows. Production performance and query plans were not measured.
- The borrow migration has a misspelled delete-action method; inventory remains a nullable string and borrow status is not constrained by the schema. The deployed schema and indexes were not inspected.
- Borrow-request creation still performs an active-request check followed by insertion; duplicate requests under concurrent submissions were not tested.
- Registration still lacks server-side validation for `phone` and `address`. MySQL concurrency behavior, live CSRF rejection, and upload-format behavior were not verified.
- No production database, external service, or load test was used. No fixes beyond the six scoped Assignment 4 changes are applied here.

## Original project license and attribution

The upstream repository is [pangeran-droid/library-management-system](https://github.com/pangeran-droid/library-management-system). Its [LICENSE](LICENSE) identifies the project as MIT-licensed and credits **pangeran-droid, 2025**. Preserve this attribution and license notice in redistributed copies. The original project also credits contributors through its [GitHub contributors page](https://github.com/pangeran-droid/library-management-system/graphs/contributors).
