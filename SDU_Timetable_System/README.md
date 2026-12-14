# SDU Timetable Management System

PHP + PostgreSQL web application for planning SDU course timetables.
Admins (planners) manage courses, lecturers, classrooms and allocations;
lecturers submit course requirements, request classrooms and view their timetable.

## Architecture

The code follows a layered structure with one responsibility per layer:

```
Request ─► index.php (front controller) ─► Router + src/routes.php
              └─► Controller        reads the request, checks access, calls services
                    ├─► Service     business rules (validation, allocation, approval…)
                    │     └─► Repository   all SQL, one class per area of the database
                    └─► View        HTML template that only displays prepared data
                          └─► assets/      CSS and JavaScript files
```

```
SDU_Timetable_System/
├── index.php              Single entry point (front controller)
├── .htaccess              Rewrites page URLs (my-courses.php, …) to index.php
├── assets/
│   ├── css/               Shared styles (login, admin/lecturer sidebars)
│   │   └── pages/         One stylesheet per page
│   └── js/                Shared scripts (sidebars)
│       └── pages/         One script per page
├── config/
│   └── database.php       PostgreSQL connection settings (env vars can override)
├── src/
│   ├── bootstrap.php      Autoloader (App\ namespace) + helpers
│   ├── routes.php         Page URL => controller table
│   ├── Core/              Framework-level pieces: Database, Session, Auth, Csrf,
│   │                      View, Transaction
│   ├── Controller/        Page controllers: Auth/, Admin/, Lecturer/
│   ├── Service/           Business logic (e.g. RoomMatcher, CourseRequirementService,
│   │                      ClassroomAllocationService, ChangeRequestReviewService)
│   ├── Repository/        Data access (SQL) per table group
│   └── Support/           Small helpers: Schedule (days/slots), Semester codes,
│                          Json, Format, RequirementFormat, e()/redirect()
├── views/
│   ├── layouts/           Shared <head> and page end
│   ├── partials/          Admin and lecturer sidebars
│   ├── auth/ admin/ lecturer/   One template per page
├── tools/                 Developer scripts (CLI): make_hash, reset_admin_password,
│                          admin-session-test
└── database/
    └── sdu_time.backup    PostgreSQL dump (restore with pg_restore)
```

`src/`, `config/`, `views/`, `tools/` and `database/` contain an `.htaccess`
(`Require all denied`) so that on Apache only `index.php` and `assets/` are
reachable from the browser.

Page URLs keep their original names (`login.php`, `my-courses.php`, …). They are
no longer files: the root `.htaccess` rewrites them to `index.php`, which looks the
name up in `src/routes.php`. Apache needs `mod_rewrite` enabled and
`AllowOverride All` (or at least `FileInfo`) for this folder.

### Conventions

* **Controllers** never contain SQL or HTML. They call `Auth::requireAdmin()` /
  `Auth::requireLecturer()` first, then services/repositories, then `render()`.
* **Services** return an `ActionResult` (message + success/error) or throw a
  `RuntimeException` with a user-facing message.
* **Repositories** extend `Repository` and receive the shared PDO connection.
* **Views** escape every value with `e()` and get page data from the controller.
  Data needed by JavaScript is passed via `data-*` attributes or
  `<script type="application/json">` blocks, never by printing PHP into JS.
* Admins and lecturers use separate session cookies (`SDU_ADMIN_SESSION`,
  `SDU_LECTURER_SESSION`) so both can be logged in in the same browser.

## Setup

1. Restore the database: `pg_restore -d sdu_time database/sdu_time.backup`
2. Adjust `config/database.php`, or set `SDU_DB_HOST`, `SDU_DB_PORT`,
   `SDU_DB_NAME`, `SDU_DB_USER`, `SDU_DB_PASSWORD`.
3. Serve this folder with PHP 7.4+ (with `pdo_pgsql`), e.g. locally:
   `php -S localhost:8000 index.php` (index.php acts as the router script) and open `http://localhost:8000/login.php`.

## Adding a page

1. Create `src/Controller/<Area>/<Name>Controller.php` extending `Controller`.
2. Put queries in a repository and rules in a service.
3. Add `views/<area>/<name>.php`, plus `assets/css/pages/<name>.css` /
   `assets/js/pages/<name>.js` if needed.
4. Register the URL in `src/routes.php`:
   ```php
   '<name>.php' => <Area>\<Name>Controller::class,
   ```
