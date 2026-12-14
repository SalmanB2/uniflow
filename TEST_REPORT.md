# UniFlow – Test & Review Report (11 Dec 2026)

**Method:** (1) full code review of all 27 files of the original; (2) the original was run on PHP 8.3 + MariaDB 10.11 and exercised with HTTP requests; (3) the polished version was run on the same stack and checked with an automated end-to-end suite of **101 checks** (all passing, 0 PHP warnings/errors in the server log).

## A. Problems found in the original (and what was done)

| # | Severity | Finding | How it was confirmed | Fix in polished version |
|---|---|---|---|---|
| 1 | High | `test.php` calls `phpinfo()` and is public | `GET /uniflow/test.php` → 200 | File removed |
| 2 | High | `display_errors` forced ON in `login.php` / `register.php`; sending `email[]=x` crashed with a Fatal error that printed the server's file path | Reproduced | One `APP_DEBUG` switch; all inputs read through safe helpers, so arrays can't crash pages |
| 3 | High | No CSRF protection; logout is a plain link (any page can log a user out) | Code review; `GET /logout.php` logged the user out | CSRF token on every POST; logout is POST-only |
| 4 | Medium | `database/uniflow.sql` and `includes/*.php` reachable by URL | → 200 | `.htaccess` deny rules (see "Not verified" below) |
| 5 | Medium | Invalid `due_date` or a title > 200 chars → HTTP 500 "Uncaught PDOException"; missing `due_date` → PHP warning | Reproduced with crafted POSTs | Server-side validation for every field with clear messages |
| 6 | Medium | Session cookie had no `HttpOnly` / `SameSite` flags | Response header inspected | Hardened cookie parameters, `session_regenerate_id` before storing the user |
| 7 | Medium | No brute-force protection; response time reveals whether an email exists | Code review | Throttle after 5 failures; dummy hash check |
| 8 | Medium | Register treats *every* database error as "email may already be registered" | Code review | Only error 1062 (duplicate) gets that message; others are logged |
| 9 | Medium | Projects query counts members after filtering the join to the viewer, so a non-owner would see too few members; the creator is never added as a member | Code review (not reproduced with real data) | Sub-queries; creator auto-added as member |
| 10 | Low | Calendar: overdue items listed under "Upcoming"; every deadline shows "12:00 AM"; only the 20 earliest items load; no way to add events | Reproduced | Month grid + agenda, add/delete events, deadlines shown as dates |
| 11 | Low | Dashboard "Recent tasks" is actually "earliest due", completed tasks included | Code review | "Upcoming deadlines" excludes completed tasks; overdue counter added |
| 12 | Low | Avatar initial uses `substr()`, which splits multi-byte letters (Korean, Bengali) | Code review | `initial()` helper (tested with 김) |
| 13 | Low | `/uniflow/` hard-coded ~25 times; inline `onchange`/`onsubmit` handlers (block a strict CSP); duplicate ▦ icon for two menu items; no skip link / `aria-current` | Code review | `BASE_URL`, `url()`, SVG icons, `data-*` attributes + `app.js`, ARIA |
| 14 | Info | Features listed as "planned" in the old README | README | Implemented: edit/delete course, edit task, projects + members + project tasks, events, month view, filters |

**Things the original did right (kept):** prepared statements everywhere, `password_hash`/`password_verify`, output escaping, ownership checks on task update/delete and course linking (verified: a second user could not change or delete another user's data).

## B. Automated end-to-end suite – 101/101 passed
Covers: page protection (7 pages), security headers, CSRF (missing/forged token), registration validation (short/mismatched password, bad email, long/empty name, array injection, duplicate), Unicode names, XSS escaping, logout, login (wrong password, throttling, case-insensitive email), course add/edit/delete + limits, task add/edit/status/delete + every validation rule, search/filter edge cases (`%`, arrays, garbage), cross-user attacks (status, delete, edit, course, event, project, members), calendar (bad month values, invalid dates, end-before-start, add/delete), projects (create, add by email, errors, assign, member permissions, removal, cascade delete), dashboard/progress for empty and populated accounts, demo data import.

## C. Not verified (be honest in your presentation)
- Run on PHP's built-in server, **not on real Apache/XAMPP**: the `.htaccess` rules need `AllowOverride All` (XAMPP's default) – check by opening `http://localhost/uniflow/database/uniflow.sql` (should be 403).
- **No browser was available**, so the visual layout (CSS, dark mode, mobile menu, calendar grid) was checked structurally (valid, balanced HTML on all pages; every CSS class defined) but not by eye. Please click through each page once.
- No load/performance or concurrency testing; no automated accessibility audit.
