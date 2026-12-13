# UniFlow – Student Productivity & Management Platform

A PHP + MySQL web app that helps university students manage **courses, tasks, deadlines, a calendar and group projects** in one place.
Runs locally on XAMPP (Apache + MySQL/MariaDB). Needs PHP 7.4 or newer.

## 1. Install (XAMPP on Windows)
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the `uniflow` folder to `C:\xampp\htdocs\` → `C:\xampp\htdocs\uniflow\`.
3. Open `http://localhost/phpmyadmin` → **Import** → choose `database/uniflow.sql` → **Go**.
4. (Optional, for presentations) import `database/demo_data.sql` the same way.
   Demo login: `demo@uniflow.test` / `Demo12345`.
5. Open `http://localhost/uniflow/` → create an account (or use the demo login).

### Already imported the older version?
Your data keeps working. Just replace the files, then run `database/upgrade_v2.sql` once in phpMyAdmin (SQL tab). It only adds indexes.

## 2. Settings – `config/config.php`
| Setting | Meaning |
|---|---|
| `BASE_URL` | Folder name under htdocs (`/uniflow`). Use `''` if the site is at the domain root. |
| `APP_DEBUG` | `true` while developing (shows PHP errors). **Set `false` for demos/hosting.** |
| `APP_TIMEZONE` | Used for "due today / overdue" (default `Asia/Seoul`). |
| `DB_*` | Database host, name, user, password (XAMPP default: root, blank). |

## 3. Features
- Register / log in (hashed passwords, login throttling, CSRF protection)
- **Tasks:** add, edit, delete, status, priority, due date, course link, search + filters, overdue / due-soon labels
- **Courses:** add, edit, delete, per-course progress
- **Calendar:** month grid + agenda, add/delete classes, exams, project and personal events; task deadlines appear automatically
- **Group projects:** create a project, add classmates by registered email, assign tasks, track project progress
- **Progress:** overall completion, course-wise progress, open tasks by priority
- Light / dark theme, responsive layout for phones, keyboard-friendly and screen-reader-friendly markup

## 4. Folder structure
```
config/     settings + database connection
includes/   bootstrap (session, security headers), helpers, icons, page layout
pages/      tasks, courses, calendar, projects, project (detail), progress
assets/     css/style.css, js/app.js, js/theme.js
database/   uniflow.sql (schema), demo_data.sql, upgrade_v2.sql
```
Every page starts with `require 'includes/bootstrap.php'`, which loads settings, starts a hardened session, sends security headers, connects to the database and verifies the CSRF token on every POST.

## 5. Security notes
- All SQL uses prepared PDO statements; all output goes through `e()` (HTML-escaped).
- Every state-changing request is a POST with a CSRF token (logout included).
- Every query that touches user data is restricted to the logged-in user (or to project members).
- `.htaccess` files block direct browser access to `config/`, `includes/`, `database/` and `*.sql`/`*.md` files.
- This is still a **local academic project**: for real hosting also use HTTPS, a non-root database user with a password, and `APP_DEBUG=false`.

## 6. Known limitations (good "future work" for your documentation)
- No email verification or "forgot password"
- No profile page / change password
- Events can be added and deleted but not edited
- Project invitations add registered users directly (no accept/decline step)
- Login throttling is per browser session (production would track IP/account in the database)
