# SDU Timetable – React frontend

React 18 + TypeScript + Vite. Ported from the PHP pages in `php-implementation/`.

## Run
```bash
npm install
npm run dev        # http://localhost:5173  (uses the mock backend, see .env.development)
npm run build      # type-checks and writes the build to ../web/src/main/resources/public
```

Test logins (mock backend): `admin / Admin@12345`, `lecturer1 / Lecturer@123`, `lecturer2 / Lecturer@123`.
Mock data is kept per browser tab; close the tab to reset it.

## Structure
```
src/
├─ app/          Wires everything together: router, layouts per area (admin / lecturer)
├─ features/     One folder per backend module (same names as backend/)
│  └─ <feature>/
│     ├─ index.ts      Public API – the ONLY file other code may import from
│     ├─ routes.tsx    FeatureDefinition: pages + sidebar entries for each area
│     ├─ api.ts        Calls to /api/<feature>/... (never fetch() directly)
│     ├─ types.ts      Data shapes returned by the API
│     ├─ pages/        Route-level components: load data, handle actions, compose components
│     ├─ components/   Presentational pieces: receive data + callbacks through props
│     └─ lib/          Pure functions (validation etc.), no React
├─ shared/       Used by all features, knows nothing about them
│  ├─ components/  UI kit: Button, Modal, Panel, DataTable, Field, Alert, ...
│  ├─ api/http.ts  The single HTTP client (switches to mocks when VITE_USE_MOCKS=true)
│  ├─ hooks/       useAsync, useFlashMessage, useClickOutside
│  └─ lib/         Semester codes, time slots, formatting
└─ mocks/        Temporary fake backend; delete when the Java API is ready
```

## Rules
1. **Pages own state, components get props.** A component in `components/` never calls the API.
2. **Features import other features only through their `index.ts`** (like JPMS `exports`).
   `shared/` never imports from `features/`.
3. **Adding a feature:** create `features/<name>/` with a `FeatureDefinition` in `routes.tsx`,
   then add it to the list in `features/index.ts`. Routes and sidebar update automatically.
4. **API URLs mirror the backend modules:** `/api/course/...` is served by the Java `course` module.

## PHP page → React
| PHP | React page | Route |
|---|---|---|
| login.php | user/pages/LoginPage | /login |
| admin_dashboard.php | page/pages/AdminDashboardPage | /admin |
| admin-all-courses.php | course/pages/AllCoursesPage | /admin/courses |
| admin-add-courses.php | course/pages/AddCoursePage | /admin/courses/new |
| admin-change-requests.php | requests/pages/ChangeRequestsPage | /admin/change-requests |
| teacher_dashboard.php | page/pages/TeacherDashboardPage | /lecturer |
| my-courses.php | course/pages/MyCoursesPage | /lecturer/courses |
| course-requirements.php | requests/pages/CourseRequirementsPage | /lecturer/courses/:id/requirements |
| my-requests.php | requests/pages/MyRequestsPage | /lecturer/requests |
| lecturer-classrooms.php | allocation/pages/ClassroomsPage | /lecturer/classrooms |
