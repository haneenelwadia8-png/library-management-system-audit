# Performance Audit Report

**Assignment:** Assignment 4, Task 3  
**Audit date:** 2026-12-06  
**Git baseline:** `main` at `202564689c7d7ded99a69fde06d754629ff753cd`  
**Method:** Read-only code inspection. No application code, tests, dependencies, configuration, or database records were changed. No load or external testing was performed.

## Findings

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| Confirmed pattern; scaling impact suspected: catalog, history, and admin lists load and render unbounded result sets; dashboard counts hydrate entire tables | `app/Http/Controllers/HomeController.php:20,69,92,105,116`; `app/Http/Controllers/AdminController.php:28-29,41,159,247,363-365`; `resources/views/home/book.blade.php:25`; `resources/views/admin/show_book.blade.php:115`; `resources/views/admin/borrow_request.blade.php:91`; `resources/views/admin/show_user.blade.php:112` | Medium | Paginate large list views, retain search/category filters across pages, and use database `count()` queries for dashboard totals. |
| Confirmed pattern; query-count impact grows with rows: list templates lazy-load related records | `app/Http/Controllers/AdminController.php:159,247`; `resources/views/admin/show_book.blade.php:122`; `resources/views/admin/borrow_request.blade.php:91,93-110`; `app/Http/Controllers/HomeController.php:69`; `resources/views/home/book_history.blade.php:115-122` | Medium | Eager-load the required relations (for example `category`, `book`, and `user`) in the list queries and paginate the results. |
| Suspected: leading-wildcard book search may scan an increasing number of rows | `app/Http/Controllers/HomeController.php:105`; `database/migrations/2025_10_01_153407_create_books_table.php:16-17` | Low | Evaluate a database-appropriate full-text search or prefix-search strategy; confirm using an approved query plan before changing indexes or schema. |
| Confirmed repeated work; resource impact unmeasured: QR codes are regenerated for book lists and bulk PDF downloads, with all bulk QR data retained for PDF rendering | `app/Http/Controllers/AdminController.php:159-169,432-452`; `resources/views/admin/all_qr_pdf.blade.php:58`; `app/Http/Controllers/HomeController.php:133-142` | Medium | Reuse generated QR output where appropriate and process bulk PDF generation in bounded batches or pages; measure CPU and peak memory before selecting an approach. |

## Supporting evidence and confidence

1. **Unbounded collections — Confirmed code pattern; performance impact is workload-dependent.** The home and explore actions call `Book::all()` (`HomeController.php:20,92`); search and category results use `get()` without a limit (`:105,116`). Borrow history also retrieves all matching records (`:69`). Admin book and borrow lists load all records (`AdminController.php:159,247`), and the user list uses `all()` or an unbounded `get()` (`:355-365`). Their views iterate the returned collections. The dashboard uses `User::all()->count()` and `Book::all()->count()` (`AdminController.php:28-29`), hydrating model collections just to count them. No `paginate()` calls were found in the reviewed application controllers/routes. The resulting latency, response size, and memory use have not been measured.

2. **Relationship N+1 queries — Confirmed query pattern; actual query totals are unmeasured.** `AdminController::show_book()` loads books without eager loading (`:159`); the row template reads `$b->category->cat_title` (`show_book.blade.php:122`). `borrow_request()` loads borrows without eager loading (`AdminController.php:247`), while each row reads its user and book relations (`borrow_request.blade.php:93-110`). The user history similarly loads borrow rows (`HomeController.php:69`) and reads each row's book relation (`book_history.blade.php:117-122`). These per-row lazy relation accesses can add queries as result rows grow.

3. **Book search — Suspected database bottleneck.** Search applies `LIKE` with a leading wildcard to both `title` and `auther_name` (`HomeController.php:105`). The create-books migration declares these columns but no search index (`create_books_table.php:16-17`). Standard B-tree indexes generally cannot efficiently satisfy a leading-wildcard pattern; the actual plan and impact depend on the database engine, existing indexes, and catalog size, none of which were measured or changed.

4. **QR generation and bulk PDF — Confirmed repeated computation; resource pressure is suspected, not measured.** The admin book-list action loads every book and creates/encodes one QR image per row on each request (`AdminController.php:159-169`). The bulk-PDF action loads all books, generates another QR for each, accumulates every base64 string in `$qrData`, then renders the complete collection through DomPDF (`AdminController.php:432-452`; `all_qr_pdf.blade.php:58`). The book-details action also generates and encodes a QR on each request (`HomeController.php:133-142`). CPU time and peak memory have not been measured.

## Other requested areas and measurement limits

- **Caching:** No explicit application cache calls were found in the reviewed controllers/routes. This alone does not establish a performance defect; whether caching is beneficial depends on measured traffic, data freshness requirements, and cache invalidation behavior.
- **Loops:** The catalog/list rendering loops are tied to the unbounded collections above. The QR loops are covered in finding 4. No separate expensive loop or redundant-processing issue was confirmed from the inspected code.
- **Response time, memory, and resource consumption:** No application profiling, tracing, benchmark, or load test was performed. No measured latency, memory, throughput, or capacity figures are available; performance impact statements above are code-based risks, not benchmark results.
