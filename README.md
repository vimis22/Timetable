# SDU Timetable

Modular timetable system: **Java 21 + JPMS** backend (one Maven module per component), **React** frontend
(packaged as the `web` module) and **PostgreSQL**.

| Folder | Contents |
|---|---|
| `backend/` | The JPMS modules: `api` (shared interfaces), `main`, `datamanager`, `systemlog` and the feature modules |
| `frontend/` | React + TypeScript source (see `frontend/README.md`) |
| `web/` | Maven module that packages the React build |
| `dist/` | Collects all module jars into `dist/target/mods` (the module path) |
| `database/` | `schema.sql` (all tables), `seed.sql` (test data), `reset.sql` |
| `docs/` | ER diagram and the list of interfaces |
| `php-implementation/` | Asif's original PHP version (reference) |

## Run

Requirements: JDK 21, Maven, Node 20+, PostgreSQL.

```bash
# 1. Build the frontend into the web module, then all Java modules
cd frontend && npm install && npm run build && cd ..
mvn package

# 2. Start (creates the tables on first start). Database settings: DB_URL, DB_USER, DB_PASSWORD
#    Default: jdbc:postgresql://localhost:5433/timetable, user postgres, no password
java -p dist/target/mods -m dk.sdu.timetable.main/dk.sdu.timetable.main.Main

# 3. First time only: load test data
psql -d timetable -f database/seed.sql
```

Open http://localhost:8080. Test logins:

| User | Password | Role |
|---|---|---|
| admin | Admin@12345 | Admin |
| planner1 | Planner@123 | Planner |
| lecturer1 | Lecturer@123 | Teacher (Anna Jensen) |
| lecturer2 | Lecturer@123 | Teacher (Peter Nielsen) |

To start over with fresh test data: `psql -d timetable -f database/reset.sql -f database/seed.sql`.

## How the modules fit together

- Every module `requires dk.sdu.timetable.api` only; feature modules never require each other.
- Each module `provides dk.sdu.timetable.api.module.Feature`; `main` finds them with `ServiceLoader`.
- Modules share data through the read interfaces in `api.query` (`ctx.find(...)`) and react to each other
  through events (`ctx.events()`).
- Each module ships its own tables in `META-INF/migrations/V<nr>__<module>.sql`.
- Remove a module's jar from `dist/target/mods` and the rest keeps running.
