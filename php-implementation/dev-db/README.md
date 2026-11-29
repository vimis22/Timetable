# Running the PHP implementation locally

`schema.sql` is reconstructed from the queries in the PHP pages; `seed.sql` is test data.
Replace both with a real `pg_dump` of Asif's database when available.

## First-time setup (Windows, PostgreSQL 17 + PHP 8.3 installed)
```powershell
$pg = "C:\Program Files\PostgreSQL\17\bin"; $d = "$env:LOCALAPPDATA\sdu-timetable-pg"
& "$pg\initdb.exe" -D "$d\data" -U postgres -A trust -E UTF8 --locale=C
& "$pg\pg_ctl.exe" -D "$d\data" -o "-p 5433" -l "$d\pg.log" start
& "$pg\psql.exe" -h localhost -p 5433 -U postgres -c "CREATE DATABASE sdu_timetable"
& "$pg\psql.exe" -h localhost -p 5433 -U postgres -d sdu_timetable -f schema.sql
$env:PGCLIENTENCODING = "UTF8"; & "$pg\psql.exe" -h localhost -p 5433 -U postgres -d sdu_timetable -f seed.sql
```
PHP needs `extension=pdo_pgsql` enabled in `php.ini`.

## Run
```powershell
.\dev-db\start.ps1      # opens http://localhost:8000/login.php
```

| User | Password | Role |
|---|---|---|
| admin | Admin@12345 | Admin |
| lecturer1 | Lecturer@123 | Lecturer |
| lecturer2 | Lecturer@123 | Lecturer |
