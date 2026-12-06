# Security Audit Report

**Assignment:** Assignment 4, Task 3  
**Audit date:** 2026-12-06  
**Git baseline:** `main` at `202564689c7d7ded99a69fde06d754629ff753cd`  
**Method:** Read-only source and dependency-evidence review. No application code, tests, dependencies, configuration, or database records were changed. No scripts or exploits were executed, and no external security testing was performed.

## Findings

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| Confirmed: unauthenticated deletion of borrow requests | `routes/web.php:74`; `app/Http/Controllers/HomeController.php:79-83` | 🟡 MEDIUM | Require authentication, scope the record lookup to the current user, and use a CSRF-protected `POST` or `DELETE` action. |
| Confirmed: state-changing admin actions use GET | `routes/web.php:34,38,46,52-54,60`; `resources/views/admin/borrow_request.blade.php:114-116` | 🟡 MEDIUM | Convert state changes to `POST`/`DELETE` routes protected by CSRF tokens. |
| Suspected: executable upload may be served from public storage | `app/Http/Controllers/AdminController.php:125,138-142,205,223-226`; `public/.htaccess` | 🟠 HIGH | Generate server-side names/extensions from verified content, store uploads outside the document root, or explicitly disable script execution in upload directories. Confirm the deployment handler configuration. |

### Supporting evidence

1. **Unauthenticated borrow-request deletion — Confirmed.** The `/cancel_req/{id}` route has no authentication middleware. Its handler retrieves a borrow record using the supplied ID and deletes it without checking that the requester owns the record or that the record is in an appropriate state. A person able to guess or enumerate IDs could delete another user's request.

2. **State-changing admin GET routes — Confirmed.** Admin delete, approve, return, and reject operations are routed as GET requests and linked from the admin UI. The web middleware includes CSRF verification (`app/Http/Kernel.php:37`), but GET requests are not protected by CSRF tokens. With the session cookie configured as `SameSite=Lax` (`config/session.php:199`), a cross-site top-level navigation may send the admin's session cookie and invoke a state change.

3. **Public upload execution risk — Suspected.** Upload validation checks image content and MIME types, but the destination filename retains the client-provided filename and extension; uploads are moved into `public/book`. A valid image/polyglot using a `.php` extension could be stored under that extension. If the deployment executes PHP files in this directory, requesting such a file could execute embedded PHP. The upload routes are inside the admin middleware group (`routes/web.php:34,44,48`), so this requires an authenticated admin. Deployment handler behavior was not tested; exploitability is therefore unconfirmed.

## Dependency evidence

- `npm-audit-before.json:974-981` records 11 advisories (8 high, 3 moderate). The declared npm dependencies in `package.json` are development dependencies, and the reviewed frontend entry point imports only `./bootstrap`. The snapshot alone does not establish a reachable production exploit.
- `composer-audit-before.json` records advisories affecting packages including Dompdf, Guzzle, and Laravel. The lockfile lists Dompdf `v3.1.4` (`composer.lock:815-816`), Guzzle `7.10.0` (`composer.lock:1307-1308`), and Laravel `v10.49.1` (`composer.lock:1783-1784`). The Laravel TokenGuard advisory appears at `composer-audit-before.json:706-707`; the checked authentication configuration defines the session guard, and the API route uses Sanctum. The reviewed PDF path uses generated QR PNGs and escaped book titles; no attacker-controlled SVG input was found. These are recorded advisories requiring triage, but the reviewed evidence does not establish a reachable exploit path. No new dependency audit was run.

## Areas checked without a reportable finding

- **SQL injection:** No raw-query sinks were found in reviewed application code; observed searches use Eloquent/query-builder methods.
- **XSS:** Reviewed views render user and book values with escaped Blade expressions. Raw Blade output found was framework-generated or not evidenced as attacker-controlled.
- **Mass assignment:** No broad request-to-model assignment was found. User registration explicitly selects attributes, and `User::$fillable` excludes `usertype`.
- **Authentication and authorization:** Admin routes use `auth` and `admin` middleware. The unauthenticated borrow-request deletion is reported above.
- **Sensitive data exposure:** `.env` is not tracked (only `.env.example` is tracked); `User::$hidden` excludes password and token/two-factor secrets. The Sanctum user endpoint returns the authenticated user's own model.

## Summary

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟡 MEDIUM | `routes/web.php`, `app/Http/Controllers/HomeController.php` | `74`; `79-83` | Confirmed: unauthenticated deletion of borrow requests | 9/10 |
| 2 | 🟡 MEDIUM | `routes/web.php`, `resources/views/admin/borrow_request.blade.php` | `34,38,46,52-54,60`; `114-116` | Confirmed: state-changing admin actions use GET | 8/10 |
| 3 | 🟠 HIGH | `app/Http/Controllers/AdminController.php`, `public/.htaccess` | `125,138-142,205,223-226` | Suspected: uploaded file may execute if PHP is enabled in public upload storage | 8/10 |
