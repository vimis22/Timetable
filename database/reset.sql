-- Empties every table (keeps the structure) so database/seed.sql can be loaded again.
-- Development only:  psql -d timetable -f database/reset.sql -f database/seed.sql
TRUNCATE app_user, course_type, course, semester, building, room_type, equipment_type, log_entry
    RESTART IDENTITY CASCADE;
