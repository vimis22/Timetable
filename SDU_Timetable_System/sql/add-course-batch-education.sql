-- Adds two optional course fields: batch (Bachelor or Master) and education (free text).
-- Safe to run more than once. Existing courses keep both fields NULL (not set).
ALTER TABLE courses ADD COLUMN IF NOT EXISTS batch VARCHAR(20);

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'courses_batch_check') THEN
        ALTER TABLE courses
            ADD CONSTRAINT courses_batch_check CHECK (batch IN ('Bachelor', 'Master'));
    END IF;
END $$;

-- Adds the optional free-text education/programme of a course (e.g. "Software Engineering").
ALTER TABLE courses ADD COLUMN IF NOT EXISTS education VARCHAR(150);
