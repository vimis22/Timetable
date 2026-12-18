-- Renames semester codes to the SDU convention: E = efterår (Autumn / Winter), F = forår (Spring / Summer).
--   Autumn-F26 -> Autumn-E26     Winter-E27 -> Spring-F27
-- Safe to run more than once: only rows still using the old codes are changed.
BEGIN;
UPDATE classroom_allocations SET semester = CASE WHEN semester ~ '^Autumn-F[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2) ELSE 'Spring-F' || right(semester, 2) END WHERE semester ~ '^(Autumn-F|Winter-E)[0-9]{2}$';
UPDATE classroom_requests SET semester = CASE WHEN semester ~ '^Autumn-F[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2) ELSE 'Spring-F' || right(semester, 2) END WHERE semester ~ '^(Autumn-F|Winter-E)[0-9]{2}$';
UPDATE course_offerings SET semester = CASE WHEN semester ~ '^Autumn-F[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2) ELSE 'Spring-F' || right(semester, 2) END WHERE semester ~ '^(Autumn-F|Winter-E)[0-9]{2}$';
UPDATE course_requirements SET semester = CASE WHEN semester ~ '^Autumn-F[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2) ELSE 'Spring-F' || right(semester, 2) END WHERE semester ~ '^(Autumn-F|Winter-E)[0-9]{2}$';
UPDATE courses SET semester = CASE WHEN semester ~ '^Autumn-F[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2) ELSE 'Spring-F' || right(semester, 2) END WHERE semester ~ '^(Autumn-F|Winter-E)[0-9]{2}$';
UPDATE lecturer_courses SET semester = CASE WHEN semester ~ '^Autumn-F[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2) ELSE 'Spring-F' || right(semester, 2) END WHERE semester ~ '^(Autumn-F|Winter-E)[0-9]{2}$';
UPDATE requirement_change_requests SET semester = CASE WHEN semester ~ '^Autumn-F[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2) ELSE 'Spring-F' || right(semester, 2) END WHERE semester ~ '^(Autumn-F|Winter-E)[0-9]{2}$';
COMMIT;
