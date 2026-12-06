# Code Review and Architecture Audit

**Assignment:** Assignment 4, Task 3  
**Audit date:** 2026-12-06  
**Git baseline:** `main` at `202564689c7d7ded99a69fde06d754629ff753cd`  
**Method:** Read-only review of application controllers, models, Fortify actions, routes, migrations, relevant Blade views, and dependency manifests. No application code, tests, dependencies, configuration, migrations, or database records were changed. No downloaded scripts were executed, and no project data was uploaded.

## Findings

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| Confirmed: category create/update values are not server-side validated | `app/Http/Controllers/AdminController.php:67-73,96-102`; `database/migrations/2025_09_30_173043_create_categories_table.php:14-16` | Low | Validate `category` and `cat_name` as required strings with a length bound before saving; do not rely on the HTML `required` attribute. |
| Confirmed: registration persists `phone` and `address` without including them in validation rules | `app/Actions/Fortify/CreateNewUser.php:22-33`; `resources/views/auth/register.blade.php:23-29` | Low | Add server-side rules for these fields and persist only the validated values, with explicit nullable handling if optional. |
| Confirmed: several admin CRUD handlers dereference nullable `find()` results | `app/Http/Controllers/AdminController.php:80-82,89-100,178-180,187-193,375-377,383-401` | Low | Use `findOrFail()` or route model binding so nonexistent IDs receive a deliberate 404 instead of a null dereference. |
| Confirmed duplication; maintainability impact is subjective: book and author image upload steps are repeated in create and update flows | `app/Http/Controllers/AdminController.php:138-148,218-236` | Low | If these flows change again, extract a narrowly scoped helper for the repeated image-handling steps and keep validation/storage behavior explicit. This is a duplication observation only; upload security is covered in `SECURITY_REPORT.md`. |
| Subjective improvement, not a functional defect: `AdminController` combines category, book, borrow, user, QR, and PDF workflows | `app/Http/Controllers/AdminController.php:58-452` | Low | Consider resource-specific controllers or small actions incrementally when those workflows need further change; a broad rewrite is not warranted by this review alone. |
| Subjective style suggestion, not a functional defect: controller method naming mixes snake_case and camelCase | `app/Http/Controllers/HomeController.php:29,65,112,123`; `app/Http/Controllers/AdminController.php:412,430` | Informational | Use one convention for new PHP methods; avoid a disruptive rename of existing methods/routes solely for style. |

## Supporting evidence and classification

1. **Category validation — Confirmed.** `add_category()` assigns `$request->category` directly and saves; `update_category()` does the same with `$request->cat_name` (`AdminController.php:67-73,96-102`). The form fields have browser-side `required` attributes, but those do not validate crafted requests. The categories migration declares `cat_title` as a non-null string (`create_categories_table.php:14-16`), so missing or oversized input can reach the persistence layer without a controlled validation response.

2. **Registration field validation — Confirmed.** `CreateNewUser::create()` validates name, email, password, and terms (`CreateNewUser.php:22-27`), but then persists `$input['phone']` and `$input['address']` (`:29-33`) without rules for either. The registration view submits both fields (`register.blade.php:23-29`). Browser-required attributes are not server-side validation. No claim is made that invalid values are currently stored.

3. **Missing-record handling — Confirmed.** Admin actions such as category deletion/update, book deletion, and user deletion/update use `find()` and then immediately call methods or access properties on the result (`AdminController.php:80-82,98-102,178-180,375-377,392-401`). A nonexistent ID therefore follows an unhandled null path rather than an intentional not-found response. The separate security finding for the public borrow-request cancellation route is not repeated here.

4. **Duplicated upload flow — Confirmed duplication; impact is subjective.** Both `store_book()` and `update_book()` repeat image detection, name construction, movement, and model assignment for book and author images (`AdminController.php:138-148,218-236`). This creates parallel code paths that can drift. The security implications of public storage and client-derived names remain solely in `SECURITY_REPORT.md`; this report does not count them again.

5. **Controller responsibility — Subjective architecture observation.** `AdminController` contains category CRUD (`:58-104`), book CRUD (`:107-242`), borrow workflows (`:245-323`), user CRUD (`:325-409`), and QR/PDF handling (`:412-452`). This is concrete responsibility concentration, but whether it warrants extraction depends on future change rate and team needs; no mandatory architectural rewrite is proposed.

6. **Naming consistency — Subjective style observation.** Existing methods such as `borrow_books`, `book_history`, `cat_search`, and `book_details` use snake_case, while `downloadQr` and `generateAllQrPdf` use camelCase. This is not a runtime defect; the recommendation is limited to future code.

## Review scope, prior-report overlaps, and limitations

- The security issues already documented in `SECURITY_REPORT.md` (borrow-request authorization, state-changing GET routes, and upload execution risk) are not repeated. The image-upload duplication above is only a maintainability observation.
- Pagination, N+1 relationships, leading-wildcard search, and QR/PDF resource use are already covered in `PERFORMANCE_REPORT.md`; they are not reported as new code-review findings.
- Borrow transaction/state consistency, quantity schema, FK action, and index concerns are already covered in `DATABASE_REPORT.md`; they are not repeated here.
- No confirmed unnecessary dependency was established from static inspection. DomPDF and Endroid QR Code have direct application use; Laravel/Jetstream/Sanctum functionality is referenced in application code and views. Other manifest entries were not labeled unused based only on absence of a direct import.
- Subjective observations are explicitly labeled. No behavior, package, architecture, test, or configuration was changed or executed as part of this review.
